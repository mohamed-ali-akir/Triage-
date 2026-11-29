package fr.triage.mobile.ui

import fr.triage.mobile.core.api.Labelled
import fr.triage.mobile.core.api.LoginRequest
import fr.triage.mobile.core.api.LoginResponse
import fr.triage.mobile.core.api.MeResponse
import fr.triage.mobile.core.api.MessageDto
import fr.triage.mobile.core.api.MessageRequest
import fr.triage.mobile.core.api.MessageResponse
import fr.triage.mobile.core.api.PageMeta
import fr.triage.mobile.core.api.PersonDto
import fr.triage.mobile.core.api.StatusRequest
import fr.triage.mobile.core.api.TicketDto
import fr.triage.mobile.core.api.TicketListResponse
import fr.triage.mobile.core.api.TicketResponse
import fr.triage.mobile.core.api.TriageApi
import fr.triage.mobile.core.api.UserProfile
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.test.TestDispatcher
import kotlinx.coroutines.test.UnconfinedTestDispatcher
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.setMain
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.ResponseBody.Companion.toResponseBody
import org.junit.rules.TestWatcher
import org.junit.runner.Description
import retrofit2.HttpException
import retrofit2.Response

/**
 * The API seen by the ViewModels, without a network: each test says what the server answers.
 * The real repositories of core sit in between, so the error translation is the real one too.
 */
class FakeTriageApi : TriageApi {
    val loginRequests = mutableListOf<LoginRequest>()
    var loginAnswer: suspend (LoginRequest) -> LoginResponse = { error("login was not expected") }

    var logoutCalls = 0

    val requestedPages = mutableListOf<Int>()
    var ticketsAnswer: suspend (page: Int) -> TicketListResponse = { error("tickets were not expected") }

    var ticketCalls = 0
    var ticketAnswer: suspend (id: Int) -> TicketResponse = { error("ticket was not expected") }

    val statusRequests = mutableListOf<StatusRequest>()
    var statusAnswer: suspend (id: Int, body: StatusRequest) -> TicketResponse = { _, _ -> error("status was not expected") }

    val messageRequests = mutableListOf<MessageRequest>()
    var messageAnswer: suspend (id: Int, body: MessageRequest) -> MessageResponse = { _, _ -> error("message was not expected") }

    override suspend fun login(body: LoginRequest): LoginResponse {
        loginRequests += body
        return loginAnswer(body)
    }

    override suspend fun logout(): Response<Unit> {
        logoutCalls++
        return Response.success(Unit)
    }

    override suspend fun me(): MeResponse = MeResponse(technician)

    override suspend fun tickets(status: String?, page: Int): TicketListResponse {
        requestedPages += page
        return ticketsAnswer(page)
    }

    override suspend fun ticket(id: Int): TicketResponse {
        ticketCalls++
        return ticketAnswer(id)
    }

    override suspend fun updateStatus(id: Int, body: StatusRequest): TicketResponse {
        statusRequests += body
        return statusAnswer(id, body)
    }

    override suspend fun postMessage(id: Int, body: MessageRequest): MessageResponse {
        messageRequests += body
        return messageAnswer(id, body)
    }
}

val technician = UserProfile(id = 2, name = "Thomas Bernard", email = "tech1@triage.test", role = "technician")

fun ticket(id: Int, allowedStatuses: List<Labelled> = emptyList()): TicketDto =
    TicketDto(
        id = id,
        title = "Ticket $id",
        status = Labelled("assigned", "Assigné"),
        requester = PersonDto(10, "Julie Martin"),
        createdAt = "2026-11-23T12:19:50+01:00",
        updatedAt = "2026-11-23T12:19:50+01:00",
        allowedStatuses = allowedStatuses,
        canReply = true,
    )

/** One page of the list, as the API sends it (20 tickets per page). */
fun ticketPage(current: Int, last: Int, total: Int, ids: IntRange): TicketListResponse =
    TicketListResponse(ids.map { ticket(it) }, PageMeta(currentPage = current, lastPage = last, total = total))

fun message(id: Int, body: String, isInternal: Boolean): MessageDto =
    MessageDto(id, body, isInternal, PersonDto(technician.id, technician.name), "2026-11-23T12:30:00+01:00")

/** What Retrofit throws when the server answers with an error code. */
fun httpError(code: Int, body: String = "{}"): HttpException =
    HttpException(Response.error<Any>(code, body.toResponseBody("application/json".toMediaType())))

/**
 * viewModelScope runs on the main dispatcher, which does not exist on the JVM:
 * the tests replace it with one that runs each coroutine right away.
 */
@OptIn(ExperimentalCoroutinesApi::class)
class MainDispatcherRule(private val dispatcher: TestDispatcher = UnconfinedTestDispatcher()) : TestWatcher() {
    override fun starting(description: Description) {
        Dispatchers.setMain(dispatcher)
    }

    override fun finished(description: Description) {
        Dispatchers.resetMain()
    }
}
