import Foundation

/// The small port the API client sends its requests through. The application implements it with
/// `URLSession`; the tests answer with the responses recorded in `contracts/api-v1/`.
///
/// An implementation throws when no response arrived at all (no network, timeout): the client
/// treats any such error as `TriageError.offline`.
public protocol HTTPClient: Sendable {
    func send(_ request: HTTPRequest) async throws -> HTTPResponse
}

public struct HTTPRequest: Hashable, Sendable {
    public enum Method: String, Sendable {
        case get = "GET"
        case post = "POST"
        case patch = "PATCH"
    }

    public let method: Method
    public let url: URL
    public let headers: [String: String]
    public let body: Data?

    public init(method: Method, url: URL, headers: [String: String], body: Data?) {
        self.method = method
        self.url = url
        self.headers = headers
        self.body = body
    }
}

public struct HTTPResponse: Hashable, Sendable {
    public let status: Int
    /// Header names in lower case: HTTP header names are case-insensitive.
    public let headers: [String: String]
    public let body: Data

    public init(status: Int, headers: [String: String], body: Data) {
        self.status = status
        self.body = body
        var lowercased: [String: String] = [:]
        for (name, value) in headers {
            lowercased[name.lowercased()] = value
        }
        self.headers = lowercased
    }
}
