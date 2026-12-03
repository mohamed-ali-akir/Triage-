import Foundation
import Testing

@testable import TriageApp

/// Answers what the test prepared, and counts the requests.
private final class FakeAuthenticator: OwnerAuthenticator, @unchecked Sendable {
    private let lock = NSLock()
    private let answer: Bool
    private var count = 0

    init(answer: Bool) {
        self.answer = answer
    }

    var requests: Int { lock.withLock { count } }

    func authenticate(reason: String) async -> Bool {
        lock.withLock { count += 1 }
        return answer
    }
}

@Suite("Face ID lock")
@MainActor
struct AppLockTests {
    private let defaults = UserDefaults(suiteName: "fr.triage.tests.\(UUID().uuidString)")!

    @Test("Disabled by default: leaving the application locks nothing")
    func disabledByDefault() {
        let lock = AppLock(defaults: defaults, authenticator: FakeAuthenticator(answer: true))

        lock.didEnterBackground()

        #expect(!lock.isEnabled)
        #expect(!lock.isLocked)
    }

    @Test("Once enabled, the setting is kept and the next launch starts locked")
    func keptSetting() {
        let lock = AppLock(defaults: defaults, authenticator: FakeAuthenticator(answer: true))
        lock.isEnabled = true

        let next = AppLock(defaults: defaults, authenticator: FakeAuthenticator(answer: true))

        #expect(next.isEnabled)
        #expect(next.isLocked)
    }

    @Test("Coming back asks for the owner, and a success unlocks")
    func unlock() async {
        let authenticator = FakeAuthenticator(answer: true)
        let lock = AppLock(defaults: defaults, authenticator: authenticator)
        lock.isEnabled = true
        lock.didEnterBackground()

        #expect(lock.isLocked)

        await lock.unlock(reason: "test")

        #expect(!lock.isLocked)
        #expect(authenticator.requests == 1)
    }

    @Test("A failed authentication keeps the application locked")
    func failure() async {
        let lock = AppLock(defaults: defaults, authenticator: FakeAuthenticator(answer: false))
        lock.isEnabled = true
        lock.didEnterBackground()

        await lock.unlock(reason: "test")

        #expect(lock.isLocked)
    }

    @Test("An unlocked application asks for nothing")
    func nothingToUnlock() async {
        let authenticator = FakeAuthenticator(answer: true)
        let lock = AppLock(defaults: defaults, authenticator: authenticator)

        await lock.unlock(reason: "test")

        #expect(authenticator.requests == 0)
    }
}

@Suite("Privacy")
struct PrivacyTests {
    @Test("The privacy manifest declares no tracking and no collected data")
    func manifest() throws {
        let url = try #require(Bundle.main.url(forResource: "PrivacyInfo", withExtension: "xcprivacy"))
        let data = try Data(contentsOf: url)
        let manifest = try #require(
            try PropertyListSerialization.propertyList(from: data, format: nil) as? [String: Any]
        )

        #expect(manifest["NSPrivacyTracking"] as? Bool == false)
        #expect((manifest["NSPrivacyCollectedDataTypes"] as? [Any])?.isEmpty == true)
        #expect((manifest["NSPrivacyTrackingDomains"] as? [Any])?.isEmpty == true)
    }

    @Test("Face ID says why it is used")
    func faceIDReason() throws {
        let reason = try #require(Bundle.main.object(forInfoDictionaryKey: "NSFaceIDUsageDescription") as? String)

        #expect(!reason.isEmpty)
    }
}
