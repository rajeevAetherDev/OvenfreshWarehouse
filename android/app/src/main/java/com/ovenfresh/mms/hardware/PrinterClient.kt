package com.ovenfresh.mms.hardware

import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.io.OutputStream
import java.net.Socket

/**
 * TCP/IP Thermal Printer Client
 * Supports ZPL (Zebra), EPL, and ESC/POS commands
 * 
 * Common barcode label printers: Zebra, TSC, Honeywell, etc.
 */
class PrinterClient(
    private val ipAddress: String,
    private val port: Int = 9100 // Standard RAW printing port
) {
    private var socket: Socket? = null
    private var outputStream: OutputStream? = null
    
    /**
     * Connect to printer
     */
    suspend fun connect(): Boolean = withContext(Dispatchers.IO) {
        try {
            socket = Socket(ipAddress, port).apply {
                soTimeout = 10000
            }
            outputStream = socket!!.getOutputStream()
            true
        } catch (e: Exception) {
            disconnect()
            false
        }
    }
    
    /**
     * Disconnect from printer
     */
    fun disconnect() {
        try {
            outputStream?.close()
            socket?.close()
        } catch (e: Exception) {
            // Ignore
        }
        outputStream = null
        socket = null
    }
    
    /**
     * Send raw data to printer
     */
    suspend fun sendRaw(data: ByteArray): Boolean = withContext(Dispatchers.IO) {
        try {
            if (socket?.isConnected != true) {
                if (!connect()) return@withContext false
            }
            
            outputStream?.apply {
                write(data)
                flush()
            }
            true
        } catch (e: Exception) {
            false
        }
    }
    
    /**
     * Send text command to printer
     */
    suspend fun sendCommand(command: String): Boolean {
        return sendRaw(command.toByteArray())
    }
    
    /**
     * Print a lot label using ZPL format
     * Suitable for Zebra and ZPL-compatible printers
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
        val zpl = buildZplLotLabel(barcode, itemName, lotNumber, expiryDate, quantity, uom, location)
        return sendCommand(zpl)
    }
    
    /**
     * Print a location label
     */
    suspend fun printLocationLabel(
        locationCode: String,
        locationName: String,
        locationType: String
    ): Boolean {
        val zpl = buildZplLocationLabel(locationCode, locationName, locationType)
        return sendCommand(zpl)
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
        val zpl = buildZplBatchLabel(batchId, recipeName, outputItem, quantity, productionDate, expiryDate)
        return sendCommand(zpl)
    }
    
    /**
     * Test printer connection by printing a test label
     */
    suspend fun printTestLabel(): Boolean {
        val zpl = """
            ^XA
            ^FO50,50^A0N,40,40^FDOvenFresh MMS^FS
            ^FO50,100^A0N,30,30^FDPrinter Test^FS
            ^FO50,150^BY2^BCN,80,Y,N,N^FD12345TEST^FS
            ^FO50,260^A0N,25,25^FDConnection OK^FS
            ^XZ
        """.trimIndent()
        return sendCommand(zpl)
    }
    
    /**
     * Build ZPL for lot label
     * Standard 4x2 inch label
     */
    private fun buildZplLotLabel(
        barcode: String,
        itemName: String,
        lotNumber: String?,
        expiryDate: String?,
        quantity: String,
        uom: String,
        location: String?
    ): String {
        val truncatedName = if (itemName.length > 30) itemName.take(27) + "..." else itemName
        
        return """
^XA
^PW609
^LL406

^FO30,20^A0N,35,35^FD${truncatedName}^FS

^FO30,70^BY3^BCN,100,N,N,N^FD${barcode}^FS
^FO30,180^A0N,28,28^FD${barcode}^FS

^FO30,220^A0N,25,25^FDLot: ${lotNumber ?: "-"}^FS
^FO300,220^A0N,25,25^FDExp: ${expiryDate ?: "-"}^FS

^FO30,260^A0N,35,35^FDQty: ${quantity} ${uom}^FS

${if (location != null) "^FO30,310^A0N,25,25^FDLoc: ${location}^FS" else ""}

^FO30,360^A0N,20,20^FDOVENFRESH MMS^FS

^XZ
        """.trimIndent()
    }
    
    /**
     * Build ZPL for location label
     * Standard 4x1 inch label
     */
    private fun buildZplLocationLabel(
        locationCode: String,
        locationName: String,
        locationType: String
    ): String {
        return """
^XA
^PW609
^LL203

^FO30,20^A0N,45,45^FD${locationCode}^FS

^FO30,80^BY3^BCN,60,N,N,N^FD${locationCode}^FS

^FO30,155^A0N,25,25^FD${locationName}^FS
^FO400,155^A0N,20,20^FD${locationType}^FS

^XZ
        """.trimIndent()
    }
    
    /**
     * Build ZPL for production batch label
     * Standard 4x3 inch label
     */
    private fun buildZplBatchLabel(
        batchId: String,
        recipeName: String,
        outputItem: String,
        quantity: String,
        productionDate: String,
        expiryDate: String?
    ): String {
        val truncatedRecipe = if (recipeName.length > 25) recipeName.take(22) + "..." else recipeName
        val truncatedItem = if (outputItem.length > 30) outputItem.take(27) + "..." else outputItem
        
        return """
^XA
^PW609
^LL609

^FO30,20^A0N,30,30^FDPRODUCTION BATCH^FS

^FO30,60^A0N,40,40^FD${truncatedRecipe}^FS

^FO30,120^BY3^BCN,100,N,N,N^FD${batchId}^FS
^FO30,230^A0N,28,28^FD${batchId}^FS

^FO30,280^A0N,30,30^FD${truncatedItem}^FS

^FO30,330^A0N,35,35^FDQty: ${quantity}^FS

^FO30,390^A0N,25,25^FDProd: ${productionDate}^FS
^FO300,390^A0N,25,25^FDExp: ${expiryDate ?: "-"}^FS

^FO30,450^GB550,0,2^FS
^FO30,470^A0N,20,20^FDOVENFRESH MMS - PRODUCED GOODS^FS

^XZ
        """.trimIndent()
    }
    
    /**
     * Check if connected
     */
    fun isConnected(): Boolean = socket?.isConnected == true
}

/**
 * Label template types
 */
enum class LabelType {
    LOT,
    LOCATION,
    PRODUCTION_BATCH,
    SHELF,
    SHIPPING
}

