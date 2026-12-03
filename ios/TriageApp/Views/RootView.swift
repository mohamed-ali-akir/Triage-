import SwiftUI
import TriagePresentation

/// Shows the login screen or the tickets, depending on the session.
struct RootView: View {
    let container: AppContainer

    var body: some View {
        if let current = container.session.session {
            TicketListScreen(container: container, session: current)
                // A new session gets new screens: nothing of the previous one is kept.
                .id(current.token)
        } else {
            LoginScreen(model: container.makeLogin(), sessionModel: container.session)
        }
    }
}
