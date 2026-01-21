package com.ovenfresh.mms.data.api

import com.ovenfresh.mms.data.model.*
import retrofit2.Response
import retrofit2.http.*

/**
 * OvenFresh MMS API Service
 */
interface ApiService {
    
    // ============================================================
    // AUTH
    // ============================================================
    
    @POST("auth/login")
    suspend fun login(@Body request: LoginRequest): Response<LoginResponse>
    
    @GET("auth/me")
    suspend fun getCurrentUser(): Response<ApiResponse<User>>
    
    // ============================================================
    // MASTERS
    // ============================================================
    
    @GET("locations/tree")
    suspend fun getLocationsTree(): Response<ApiResponse<LocationTree>>
    
    @GET("locations")
    suspend fun getLocations(
        @Query("type") type: String? = null,
        @Query("active") active: String = "1"
    ): Response<ApiResponse<List<Location>>>
    
    @GET("items")
    suspend fun getItems(
        @Query("type") type: String? = null,
        @Query("category_id") categoryId: Int? = null,
        @Query("search") search: String? = null
    ): Response<ApiResponse<List<Item>>>
    
    @GET("items/{item_id}")
    suspend fun getItem(@Path("item_id") itemId: Int): Response<ApiResponse<Item>>
    
    @GET("stations")
    suspend fun getStations(
        @Query("type") type: String? = null
    ): Response<ApiResponse<List<Station>>>
    
    @GET("scales")
    suspend fun getScales(
        @Query("station_id") stationId: Int? = null
    ): Response<ApiResponse<List<Scale>>>
    
    // ============================================================
    // SCANNING
    // ============================================================
    
    @POST("scan/barcode")
    suspend fun scanBarcode(@Body request: Map<String, String>): Response<ApiResponse<ScanResponse>>
    
    // ============================================================
    // INBOUND (GRN)
    // ============================================================
    
    @POST("inbound/gate-receive")
    suspend fun createGrn(@Body request: CreateGrnRequest): Response<ApiResponse<CreateGrnResponse>>
    
    @GET("inbound/grn")
    suspend fun listGrns(
        @Query("status") status: String? = null
    ): Response<ApiResponse<List<GrnHeader>>>
    
    @GET("inbound/grn/{grn_id}")
    suspend fun getGrn(@Path("grn_id") grnId: Int): Response<ApiResponse<GrnHeader>>
    
    @POST("inbound/putaway")
    suspend fun putaway(@Body request: PutawayRequest): Response<ApiResponse<Any>>
    
    // ============================================================
    // INVENTORY
    // ============================================================
    
    @POST("inventory/movements")
    suspend fun createMovement(@Body request: MovementRequest): Response<ApiResponse<MovementResponse>>
    
    @GET("inventory/balance")
    suspend fun getBalance(
        @Query("location_id") locationId: Int? = null,
        @Query("item_id") itemId: Int? = null
    ): Response<ApiResponse<Any>>
    
    @GET("trace/lot/{lot_id}")
    suspend fun traceLot(@Path("lot_id") lotId: Int): Response<ApiResponse<Any>>
    
    // ============================================================
    // PICKING
    // ============================================================
    
    @GET("picking/assignments")
    suspend fun getPickingAssignments(
        @Query("user_id") userId: Int? = null,
        @Query("status") status: String? = null
    ): Response<ApiResponse<List<PickingAssignment>>>
    
    @GET("picking/assignments/{assignment_id}")
    suspend fun getPickingAssignment(
        @Path("assignment_id") assignmentId: Int
    ): Response<ApiResponse<PickingAssignment>>
    
    @POST("picking/confirm")
    suspend fun confirmPicking(@Body request: ConfirmPickRequest): Response<ApiResponse<Any>>
    
    // ============================================================
    // PRODUCTION
    // ============================================================
    
    @GET("production/orders")
    suspend fun getProductionOrders(
        @Query("status") status: String? = null,
        @Query("station_id") stationId: Int? = null
    ): Response<ApiResponse<List<ProductionOrder>>>
    
    @GET("production/orders/{order_id}")
    suspend fun getProductionOrder(
        @Path("order_id") orderId: Int
    ): Response<ApiResponse<ProductionOrder>>
    
    @GET("production/orders/{order_id}/dispense-sequence")
    suspend fun getDispenseSequence(
        @Path("order_id") orderId: Int
    ): Response<ApiResponse<DispenseSequence>>
    
    @POST("production/dispense/start")
    suspend fun startDispense(@Body request: StartDispenseRequest): Response<ApiResponse<DispenseSequence>>
    
    @POST("production/dispense/scan-ingredient")
    suspend fun scanIngredient(@Body request: ScanIngredientRequest): Response<ApiResponse<ScanIngredientResponse>>
    
    @POST("production/dispense/record-weight")
    suspend fun recordWeight(@Body request: RecordWeightRequest): Response<ApiResponse<RecordWeightResponse>>
    
    @POST("production/complete")
    suspend fun completeBatch(@Body request: CompleteBatchRequest): Response<ApiResponse<Any>>
}

