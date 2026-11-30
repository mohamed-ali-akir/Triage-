package fr.triage.mobile.data

import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test
import java.security.ProviderException
import javax.crypto.AEADBadTagException

/**
 * What KeystoreTokenStore does when the Android Keystore fails: the token is treated as
 * missing (the app shows the login screen) instead of crashing the app when it starts.
 */
class KeystoreFailureTest {
    @Test
    fun `a working Keystore gives the value`() {
        assertEquals("1|jeton", orNullIfKeystoreFails { "1|jeton" })
    }

    @Test
    fun `a key invalidated or a secure hardware error gives no token`() {
        // ProviderException is a runtime exception, not a GeneralSecurityException.
        assertNull(orNullIfKeystoreFails<String> { throw ProviderException("Keystore operation failed") })
    }

    @Test
    fun `a value encrypted with another key gives no token`() {
        assertNull(orNullIfKeystoreFails<String> { throw AEADBadTagException("Tag mismatch") })
    }

    @Test
    fun `a damaged stored value gives no token`() {
        assertNull(orNullIfKeystoreFails<String> { throw IllegalArgumentException("bad base-64") })
    }

    @Test
    fun `a Keystore that cannot be opened gives no token`() {
        assertNull(orNullIfKeystoreFails<String> { throw java.io.IOException("KeyStore.load failed") })
    }

    @Test(expected = IllegalStateException::class)
    fun `any other exception is a bug and is not hidden`() {
        orNullIfKeystoreFails<String> { throw IllegalStateException("bug") }
    }
}
