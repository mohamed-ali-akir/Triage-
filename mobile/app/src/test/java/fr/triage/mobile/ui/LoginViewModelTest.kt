package fr.triage.mobile.ui

import fr.triage.mobile.core.api.LoginResponse
import fr.triage.mobile.core.data.AuthRepository
import fr.triage.mobile.core.data.InMemoryTokenStore
import fr.triage.mobile.ui.login.LoginViewModel
import kotlinx.coroutines.CompletableDeferred
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Rule
import org.junit.Test

class LoginViewModelTest {
    @get:Rule
    val mainDispatcher = MainDispatcherRule()

    private val api = FakeTriageApi()
    private val tokens = InMemoryTokenStore()
    private val viewModel = LoginViewModel(AuthRepository(api, tokens), deviceName = "Pixel 8")

    private fun fillIn(email: String = "tech1@triage.test", password: String = "password") {
        viewModel.onEmailChange(email)
        viewModel.onPasswordChange(password)
    }

    @Test
    fun `a missing field is reported without calling the server`() {
        fillIn(password = " ")

        viewModel.submit()

        assertTrue(viewModel.state.value.credentialsMissing)
        assertTrue(api.loginRequests.isEmpty())
    }

    @Test
    fun `typing again hides the message about missing fields`() {
        viewModel.submit()
        assertTrue(viewModel.state.value.credentialsMissing)

        viewModel.onEmailChange("t")

        assertFalse(viewModel.state.value.credentialsMissing)
    }

    @Test
    fun `a successful login keeps the token and forgets the password`() {
        api.loginAnswer = { LoginResponse("12|abc", "2026-12-23T12:19:48+01:00", technician) }
        fillIn()

        viewModel.submit()

        val state = viewModel.state.value
        assertTrue(state.isLoggedIn)
        assertFalse(state.isLoading)
        assertEquals("", state.password)
        assertEquals("12|abc", tokens.token())
        assertEquals("Pixel 8", api.loginRequests.single().deviceName)
    }

    @Test
    fun `wrong credentials show the message of the server`() {
        api.loginAnswer = { throw httpError(422, """{"message":"Identifiants incorrects.","errors":{"email":["Identifiants incorrects."]}}""") }
        fillIn()

        viewModel.submit()

        val state = viewModel.state.value
        assertFalse(state.isLoggedIn)
        assertFalse(state.needsCode)
        assertEquals("Identifiants incorrects.", state.error)
        assertNull(tokens.token())
    }

    @Test
    fun `the code field appears when the server asks for the two-factor code`() {
        api.loginAnswer = { throw httpError(422, """{"message":"Code requis.","errors":{"code":["Code requis."]}}""") }
        fillIn()

        viewModel.submit()

        assertTrue(viewModel.state.value.needsCode)
        assertEquals("Code requis.", viewModel.state.value.error)
    }

    @Test
    fun `a second tap while the first login runs sends nothing`() {
        val answer = CompletableDeferred<LoginResponse>()
        api.loginAnswer = { answer.await() }
        fillIn()

        viewModel.submit()
        assertTrue(viewModel.state.value.isLoading)
        viewModel.submit()

        answer.complete(LoginResponse("t", "x", technician))

        assertEquals(1, api.loginRequests.size)
        assertTrue(viewModel.state.value.isLoggedIn)
    }

    @Test
    fun `no network gives a message instead of a crash`() {
        api.loginAnswer = { throw java.io.IOException("unreachable") }
        fillIn()

        viewModel.submit()

        assertFalse(viewModel.state.value.isLoading)
        assertEquals("Impossible de joindre le serveur. Vérifiez votre connexion.", viewModel.state.value.error)
    }
}
