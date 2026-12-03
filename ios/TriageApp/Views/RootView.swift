import SwiftUI
import TriagePresentation

/// Shows the login screen or the tickets, depending on the session, behind the Face ID lock and
/// the cover of the app switcher.
struct RootView: View {
    let container: AppContainer

    @Environment(\.scenePhase) private var scenePhase

    var body: some View {
        ZStack {
            screens

            if container.session.isLoggedIn && container.lock.isLocked {
                LockScreen(lock: container.lock)
            } else if scenePhase != .active {
                PrivacyCover()
            }
        }
        .onChange(of: scenePhase) { _, phase in
            if phase == .background {
                container.lock.didEnterBackground()
            }
        }
    }

    @ViewBuilder
    private var screens: some View {
        if let current = container.session.session {
            TicketListScreen(container: container, session: current)
                // A new session gets new screens: nothing of the previous one is kept.
                .id(current.token)
        } else {
            LoginScreen(model: container.makeLogin(), sessionModel: container.session)
        }
    }
}
