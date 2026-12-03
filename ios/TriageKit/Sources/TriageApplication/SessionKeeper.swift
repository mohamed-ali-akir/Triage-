import Foundation
import TriageDomain

/// Gives the token of the stored session to an authorised call, and forgets the session as soon
/// as it is no longer valid: expired on the device, or refused by the server (HTTP 401).
///
/// Every use case that needs a token goes through it, so none can forget to clear a dead session.
public struct SessionKeeper: Sendable {
    private let store: any CredentialStore
    private let now: @Sendable () -> Date

    public init(store: any CredentialStore, now: @escaping @Sendable () -> Date = { Date() }) {
        self.store = store
        self.now = now
    }

    /// The stored session if it is still valid; an expired one is cleared.
    public func currentSession() -> Session? {
        guard let session = try? store.load() else {
            return nil
        }

        if session.isExpired(at: now()) {
            try? store.clear()
            return nil
        }

        return session
    }

    func authorized<Value: Sendable>(_ call: (AccessToken) async throws -> Value) async throws -> Value {
        guard let session = currentSession() else {
            throw TriageError.sessionExpired
        }

        do {
            return try await call(session.token)
        } catch TriageError.sessionExpired {
            try? store.clear()
            throw TriageError.sessionExpired
        }
    }
}
