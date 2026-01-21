package com.ovenfresh.mms.hardware

import com.ovenfresh.mms.data.local.SessionManager
import kotlinx.coroutines.flow.StateFlow
import javax.inject.Inject
import javax.inject.Singleton

/**
 * Central manager for hardware devices (scales, printers)
 */
@Singleton
class HardwareManager @Inject constructor(
    private val sessionManager: SessionManager
) {
    private var scaleClient: ScaleClient? = null
    private var printerClient: PrinterClient? = null
    
    // ============================================================
    // SCALE
    // ============================================================
    
    val scaleConnectionState: StateFlow<ConnectionState>?
        get() = scaleClient?.connectionState
    
    val currentWeight: StateFlow<WeightReading?>?
        get() = scaleClient?.currentWeight
    
    /**
     * Connect to scale using saved IP
     */
    suspend fun connectScale(): Boolean {
        val ip = sessionManager.getScaleIp() ?: return false
        return connectScale(ip)
    }
    
    /**
     * Connect to scale with specific IP
     */
    suspend fun connectScale(ip: String, port: Int = 4001): Boolean {
        disconnectScale()
        scaleClient = ScaleClient(ip, port)
        return scaleClient?.connect() == true
    }
    
    /**
     * Disconnect scale
     */
    fun disconnectScale() {
        scaleClient?.disconnect()
        scaleClient = null
    }
    
    /**
     * Check if scale is connected
     */
    fun isScaleConnected(): Boolean = scaleClient?.isConnected() == true
    
    /**
     * Get current weight reading
     */
    fun getCurrentWeight(): WeightReading? = scaleClient?.currentWeight?.value
    
    /**
     * Request stable weight
     */
    suspend fun requestStableWeight(): WeightReading? = scaleClient?.requestStableWeight()
    
    /**
     * Tare the scale
     */
    suspend fun tareScale(): Boolean = scaleClient?.tare() == true
    
    /**
     * Zero the scale
     */
    suspend fun zeroScale(): Boolean = scaleClient?.zero() == true
    
    // ============================================================
    // PRINTER
    // ============================================================
    
    /**
     * Connect to printer using saved IP
     */
    suspend fun connectPrinter(): Boolean {
        val ip = sessionManager.getPrinterIp() ?: return false
        return connectPrinter(ip)
    }
    
    /**
     * Connect to printer with specific IP
     */
    suspend fun connectPrinter(ip: String, port: Int = 9100): Boolean {
        disconnectPrinter()
        printerClient = PrinterClient(ip, port)
        return printerClient?.connect() == true
    }
    
    /**
     * Disconnect printer
     */
    fun disconnectPrinter() {
        printerClient?.disconnect()
        printerClient = null
    }
    
    /**
     * Check if printer is connected
     */
    fun isPrinterConnected(): Boolean = printerClient?.isConnected() == true
    
    /**
     * Print lot label
     */
    suspend fun printLotLabel(
        barcode: String,
        itemName: String,
        lotNumber: String?,
        expiryDate: String?,
        quantity: String,
        uom: String,
        location: String? = null
    ): Boolean {
        if (!isPrinterConnected()) {
            connectPrinter()
        }
        return printerClient?.printLotLabel(
            barcode, itemName, lotNumber, expiryDate, quantity, uom, location
        ) == true
    }
    
    /**
     * Print location label
     */
    suspend fun printLocationLabel(
        locationCode: String,
        locationName: String,
        locationType: String
    ): Boolean {
        if (!isPrinterConnected()) {
            connectPrinter()
        }
        return printerClient?.printLocationLabel(locationCode, locationName, locationType) == true
    }
    
    /**
     * Print production batch label
     */
    suspend fun printBatchLabel(
        batchId: String,
        recipeName: String,
        outputItem: String,
        quantity: String,
        productionDate: String,
        expiryDate: String?
    ): Boolean {
        if (!isPrinterConnected()) {
            connectPrinter()
        }
        return printerClient?.printBatchLabel(
            batchId, recipeName, outputItem, quantity, productionDate, expiryDate
        ) == true
    }
    
    /**
     * Print test label
     */
    suspend fun printTestLabel(): Boolean {
        if (!isPrinterConnected()) {
            connectPrinter()
        }
        return printerClient?.printTestLabel() == true
    }
    
    // ============================================================
    // CLEANUP
    // ============================================================
    
    /**
     * Disconnect all hardware
     */
    fun disconnectAll() {
        disconnectScale()
        disconnectPrinter()
    }
}

