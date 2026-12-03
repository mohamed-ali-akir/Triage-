import Foundation
import LocalAuthentication
import Observation

/// Asks the owner of the iPhone to prove it is them: Face ID, Touch ID, or the passcode.
protocol OwnerAuthenticator: Sendable {
    func authenticate(reason: String) async -> Bool
}

struct LocalAuthenticator: OwnerAuthenticator {
    func authenticate(reason: String) async -> Bool {
        // .deviceOwnerAuthentication falls back on the passcode: a failed Face ID never locks
        // the technician out of the application.
        let context = LAContext()
        return (try? await context.evaluatePolicy(.deviceOwnerAuthentication, localizedReason: reason)) ?? false
    }
}

/// The optional lock of the application: once enabled, coming back to Triage asks for Face ID.
///
/// The setting is a plain boolean in UserDefaults: it holds no personal data.
@MainActor
@Observable
final class AppLock {
    static let settingKey = "lockWithFaceID"

    private(set) var isLocked = false
    private(set) var isAuthenticating = false

    var isEnabled: Bool {
        didSet { defaults.set(isEnabled, forKey: Self.settingKey) }
    }

    @ObservationIgnored private let defaults: UserDefaults
    @ObservationIgnored private let authenticator: any OwnerAuthenticator

    init(defaults: UserDefaults = .standard, authenticator: any OwnerAuthenticator = LocalAuthenticator()) {
        self.defaults = defaults
        self.authenticator = authenticator
        self.isEnabled = defaults.bool(forKey: Self.settingKey)
        self.isLocked = isEnabled
    }

    /// The application left the screen: it is locked until the owner comes back.
    func didEnterBackground() {
        if isEnabled {
            isLocked = true
        }
    }

    func unlock(reason: String) async {
        guard isLocked, !isAuthenticating else {
            return
        }

        isAuthenticating = true
        defer { isAuthenticating = false }

        if await authenticator.authenticate(reason: reason) {
            isLocked = false
        }
    }
}
