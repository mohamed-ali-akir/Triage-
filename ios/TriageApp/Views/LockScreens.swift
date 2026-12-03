import SwiftUI

/// Hides the tickets while the application is not in front: the snapshot of the app switcher
/// shows this cover, not a ticket.
struct PrivacyCover: View {
    var body: some View {
        ZStack {
            Color(.systemBackground)
                .ignoresSafeArea()
            Label("Triage", systemImage: "lifepreserver")
                .font(.largeTitle.weight(.semibold))
        }
        .accessibilityIdentifier("privacy.cover")
    }
}

/// Shown when the Face ID lock is enabled and the technician comes back to the application.
struct LockScreen: View {
    let lock: AppLock

    var body: some View {
        ZStack {
            Color(.systemBackground)
                .ignoresSafeArea()
            VStack(spacing: 20) {
                Image(systemName: "lock.fill")
                    .font(.system(size: 48))
                    .accessibilityHidden(true)
                Text("Triage est verrouillé.")
                    .font(.title2.weight(.semibold))
                Button("Déverrouiller", action: unlock)
                    .buttonStyle(.borderedProminent)
                    .disabled(lock.isAuthenticating)
                    .accessibilityIdentifier("lock.unlock")
            }
        }
        .task { await lock.unlock(reason: reason) }
    }

    private var reason: String {
        String(localized: "Déverrouillez Triage pour voir vos tickets.")
    }

    private func unlock() {
        Task { await lock.unlock(reason: reason) }
    }
}
