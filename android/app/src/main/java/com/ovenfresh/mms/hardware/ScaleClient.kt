package com.ovenfresh.mms.hardware

import kotlinx.coroutines.*
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import java.io.BufferedReader
import java.io.InputStreamReader
import java.net.Socket
import java.net.SocketTimeoutException

/**
 * TCP/IP Scale Client for industrial weighing scales
 * Supports common protocols: Mettler-Toledo, Ohaus, A&D, etc.
 * 
 * Scale typically sends weight in format: "ST,GS,   123.45 kg" or similar
 */
class ScaleClient(
    private val ipAddress: String,
    private val port: Int = 4001
) {
    private var socket: Socket? = null
    private var reader: BufferedReader? = null
    private var connectionJob: Job? = null
    
    private val _connectionState = MutableStateFlow<ConnectionState>(ConnectionState.Disconnected)
    val connectionState: StateFlow<ConnectionState> = _connectionState.asStateFlow()
    
    private val _currentWeight = MutableStateFlow<WeightReading?>(null)
    val currentWeight: StateFlow<WeightReading?> = _currentWeight.asStateFlow()
    
    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()
    
    /**
     * Connect to the scale
     */
    suspend fun connect(): Boolean = withContext(Dispatchers.IO) {
        try {
            _connectionState.value = ConnectionState.Connecting
            _error.value = null
            
            socket = Socket(ipAddress, port).apply {
                soTimeout = 5000
                keepAlive = true
            }
            
            reader = BufferedReader(InputStreamReader(socket!!.getInputStream()))
            
            _connectionState.value = ConnectionState.Connected
            
            // Start reading weight continuously
            startWeightReading()
            
            true
        } catch (e: Exception) {
            _connectionState.value = ConnectionState.Error
            _error.value = "Failed to connect: ${e.message}"
            false
        }
    }
    
    /**
     * Disconnect from the scale
     */
    fun disconnect() {
        connectionJob?.cancel()
        try {
            reader?.close()
            socket?.close()
        } catch (e: Exception) {
            // Ignore close errors
        }
        reader = null
        socket = null
        _connectionState.value = ConnectionState.Disconnected
        _currentWeight.value = null
    }
    
    /**
     * Start continuous weight reading
     */
    private fun startWeightReading() {
        connectionJob = CoroutineScope(Dispatchers.IO).launch {
            while (isActive && socket?.isConnected == true) {
                try {
                    val line = reader?.readLine()
                    if (line != null) {
                        val weight = parseWeightLine(line)
                        if (weight != null) {
                            _currentWeight.value = weight
                        }
                    }
                } catch (e: SocketTimeoutException) {
                    // Timeout is normal, continue reading
                } catch (e: Exception) {
                    _error.value = "Read error: ${e.message}"
                    _connectionState.value = ConnectionState.Error
                    break
                }
            }
        }
    }
    
    /**
     * Request a stable weight reading (for scales that support commands)
     */
    suspend fun requestStableWeight(): WeightReading? = withContext(Dispatchers.IO) {
        try {
            socket?.getOutputStream()?.apply {
                // Common command to request stable weight
                // Different scales may use different commands
                write("S\r\n".toByteArray())
                flush()
            }
            
            // Wait for stable reading
            delay(500)
            _currentWeight.value
        } catch (e: Exception) {
            _error.value = "Command error: ${e.message}"
            null
        }
    }
    
    /**
     * Tare the scale
     */
    suspend fun tare(): Boolean = withContext(Dispatchers.IO) {
        try {
            socket?.getOutputStream()?.apply {
                // Common tare commands
                write("T\r\n".toByteArray())
                flush()
            }
            delay(200)
            true
        } catch (e: Exception) {
            _error.value = "Tare error: ${e.message}"
            false
        }
    }
    
    /**
     * Zero the scale
     */
    suspend fun zero(): Boolean = withContext(Dispatchers.IO) {
        try {
            socket?.getOutputStream()?.apply {
                write("Z\r\n".toByteArray())
                flush()
            }
            delay(200)
            true
        } catch (e: Exception) {
            _error.value = "Zero error: ${e.message}"
            false
        }
    }
    
    /**
     * Parse weight line from scale
     * Supports various formats:
     * - "ST,GS,   123.45 kg"
     * - "  123.45 kg"
     * - "123.45"
     * - "S  123.45 g"
     */
    private fun parseWeightLine(line: String): WeightReading? {
        try {
            val cleanLine = line.trim()
            
            // Determine stability
            val isStable = cleanLine.startsWith("ST") || 
                          cleanLine.startsWith("S ") ||
                          !cleanLine.contains("US") // Unstable indicator
            
            // Extract numeric value and unit
            val regex = Regex("""(-?\d+\.?\d*)\s*([a-zA-Z]+)?""")
            val match = regex.find(cleanLine)
            
            if (match != null) {
                val value = match.groupValues[1].toDoubleOrNull() ?: return null
                val unit = match.groupValues.getOrNull(2)?.uppercase() ?: "KG"
                
                return WeightReading(
                    value = value,
                    unit = normalizeUnit(unit),
                    isStable = isStable,
                    rawData = line
                )
            }
        } catch (e: Exception) {
            // Ignore parse errors
        }
        return null
    }
    
    private fun normalizeUnit(unit: String): String {
        return when (unit.uppercase()) {
            "KG", "KILOGRAM", "KILOGRAMS" -> "KG"
            "G", "GRAM", "GRAMS" -> "G"
            "LB", "LBS", "POUND", "POUNDS" -> "LB"
            "OZ", "OUNCE", "OUNCES" -> "OZ"
            else -> "KG"
        }
    }
    
    /**
     * Check if connected
     */
    fun isConnected(): Boolean = socket?.isConnected == true && 
                                  _connectionState.value == ConnectionState.Connected
}

/**
 * Connection state
 */
enum class ConnectionState {
    Disconnected,
    Connecting,
    Connected,
    Error
}

/**
 * Weight reading from scale
 */
data class WeightReading(
    val value: Double,
    val unit: String,
    val isStable: Boolean,
    val rawData: String? = null
) {
    /**
     * Convert to kilograms
     */
    fun toKilograms(): Double {
        return when (unit.uppercase()) {
            "KG" -> value
            "G" -> value / 1000.0
            "LB" -> value * 0.453592
            "OZ" -> value * 0.0283495
            else -> value
        }
    }
    
    /**
     * Format for display
     */
    fun formatDisplay(): String {
        return String.format("%.4f %s", value, unit)
    }
}

