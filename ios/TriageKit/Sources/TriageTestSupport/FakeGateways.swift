import TriageApplication
import TriageDomain

/// An authentication gateway that answers what the test prepared and records what it received.
public actor FakeAuthGateway: AuthGateway {
    public private(set) var receivedCredentials: [Credentials] = []
    public private(set) var revokedTokens: [AccessToken] = []

    private var logInResults: [Result<Session, TriageError>]
    private var logOutError: TriageError?

    public init(logInResults: [Result<Session, TriageError>] = [], logOutError: TriageError? = nil) {
        self.logInResults = logInResults
        self.logOutError = logOutError
    }

    public func logIn(_ credentials: Credentials) async throws -> Session {
        receivedCredentials.append(credentials)

        guard !logInResults.isEmpty else {
            throw TriageError.unexpectedResponse
        }

        return try logInResults.removeFirst().get()
    }

    public func logOut(token: AccessToken) async throws {
        revokedTokens.append(token)

        if let logOutError {
            throw logOutError
        }
    }
}

/// A ticket gateway that answers what the test prepared and records every call.
public actor FakeTicketGateway: TicketGateway {
    public enum Call: Hashable, Sendable {
        case tickets(status: TicketStatusFilter?, page: Int, token: AccessToken)
        case ticket(id: Int, token: AccessToken)
        case changeStatus(ticketID: Int, status: String, token: AccessToken)
        case postMessage(ticketID: Int, body: String, isInternal: Bool, token: AccessToken)
    }

    public private(set) var calls: [Call] = []

    private var ticketsResults: [Result<TicketPage, TriageError>] = []
    private var ticketResult: Result<TicketDetail, TriageError> = .failure(.unexpectedResponse)
    private var changeStatusResult: Result<TicketSummary, TriageError> = .failure(.unexpectedResponse)
    private var postMessageResult: Result<Message, TriageError> = .failure(.unexpectedResponse)

    public init() {}

    /// The answers to the next calls of `tickets`, in order; the last one is repeated.
    public func willReturnTickets(_ results: Result<TicketPage, TriageError>...) {
        ticketsResults = results
    }

    public func willReturnTicket(_ result: Result<TicketDetail, TriageError>) {
        ticketResult = result
    }

    public func willReturnStatusChange(_ result: Result<TicketSummary, TriageError>) {
        changeStatusResult = result
    }

    public func willReturnMessage(_ result: Result<Message, TriageError>) {
        postMessageResult = result
    }

    public func tickets(status: TicketStatusFilter?, page: Int, token: AccessToken) async throws -> TicketPage {
        calls.append(.tickets(status: status, page: page, token: token))

        guard let next = ticketsResults.first else {
            throw TriageError.unexpectedResponse
        }

        if ticketsResults.count > 1 {
            ticketsResults.removeFirst()
        }

        return try next.get()
    }

    public func ticket(id: Int, token: AccessToken) async throws -> TicketDetail {
        calls.append(.ticket(id: id, token: token))
        return try ticketResult.get()
    }

    public func changeStatus(ticketID: Int, to status: String, token: AccessToken) async throws -> TicketSummary {
        calls.append(.changeStatus(ticketID: ticketID, status: status, token: token))
        return try changeStatusResult.get()
    }

    public func postMessage(ticketID: Int, body: String, isInternal: Bool, token: AccessToken) async throws -> Message {
        calls.append(.postMessage(ticketID: ticketID, body: body, isInternal: isInternal, token: token))
        return try postMessageResult.get()
    }
}
