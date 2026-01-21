package com.ovenfresh.mms.data.local

import android.content.Context
import android.content.SharedPreferences
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import com.google.gson.Gson
import com.ovenfresh.mms.data.model.User

/**
 * Secure session management for user authentication and settings
 */
class SessionManager(context: Context) {
    
    private val prefs: SharedPreferences
    private val gson = Gson()
    
    init {
        val masterKey = MasterKey.Builder(context)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()
        
        prefs = EncryptedSharedPreferences.create(
            context,
            "ovenfresh_session",
            masterKey,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        )
    }
    
    // ============================================================
    // AUTH
    // ============================================================
    
    fun saveToken(token: String, expiresAt: String) {
        prefs.edit()
            .putString(KEY_TOKEN, token)
            .putString(KEY_TOKEN_EXPIRES, expiresAt)
            .apply()
    }
    
    fun getToken(): String? = prefs.getString(KEY_TOKEN, null)
    
    fun isLoggedIn(): Boolean {
        val token = getToken()
        val expiresAt = prefs.getString(KEY_TOKEN_EXPIRES, null)
        
        if (token.isNullOrBlank() || expiresAt.isNullOrBlank()) {
            return false
        }
        
        // TODO: Check if token is expired
        return true
    }
    
    fun saveUser(user: User) {
        prefs.edit()
            .putString(KEY_USER, gson.toJson(user))
            .apply()
    }
    
    fun getUser(): User? {
        val json = prefs.getString(KEY_USER, null) ?: return null
        return try {
            gson.fromJson(json, User::class.java)
        } catch (e: Exception) {
            null
        }
    }
    
    fun logout() {
        prefs.edit()
            .remove(KEY_TOKEN)
            .remove(KEY_TOKEN_EXPIRES)
            .remove(KEY_USER)
            .apply()
    }
    
    // ============================================================
    // SETTINGS
    // ============================================================
    
    fun saveServerUrl(url: String) {
        prefs.edit().putString(KEY_SERVER_URL, url).apply()
    }
    
    fun getServerUrl(): String? = prefs.getString(KEY_SERVER_URL, null)
    
    fun savePrinterIp(ip: String) {
        prefs.edit().putString(KEY_PRINTER_IP, ip).apply()
    }
    
    fun getPrinterIp(): String? = prefs.getString(KEY_PRINTER_IP, null)
    
    fun saveScaleIp(ip: String) {
        prefs.edit().putString(KEY_SCALE_IP, ip).apply()
    }
    
    fun getScaleIp(): String? = prefs.getString(KEY_SCALE_IP, null)
    
    fun saveDefaultStationId(stationId: Int) {
        prefs.edit().putInt(KEY_DEFAULT_STATION, stationId).apply()
    }
    
    fun getDefaultStationId(): Int = prefs.getInt(KEY_DEFAULT_STATION, 0)
    
    fun saveDefaultScaleId(scaleId: Int) {
        prefs.edit().putInt(KEY_DEFAULT_SCALE, scaleId).apply()
    }
    
    fun getDefaultScaleId(): Int = prefs.getInt(KEY_DEFAULT_SCALE, 0)
    
    companion object {
        private const val KEY_TOKEN = "auth_token"
        private const val KEY_TOKEN_EXPIRES = "token_expires_at"
        private const val KEY_USER = "current_user"
        private const val KEY_SERVER_URL = "server_url"
        private const val KEY_PRINTER_IP = "printer_ip"
        private const val KEY_SCALE_IP = "scale_ip"
        private const val KEY_DEFAULT_STATION = "default_station_id"
        private const val KEY_DEFAULT_SCALE = "default_scale_id"
    }
}

