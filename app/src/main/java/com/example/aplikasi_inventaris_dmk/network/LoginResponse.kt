package com.example.aplikasi_inventaris_dmk.network

import com.google.gson.annotations.SerializedName

data class LoginResponse(
    val status: String?,
    val blocked: Boolean? = null,
    val message: String?,
    val data: UserData?
)

data class UserAccessStatusResponse(
    val status: String?,
    val allowed: Boolean?,
    val blocked: Boolean?,
    val message: String?
)

data class UserData(
    val id: Int?,
    @SerializedName("user_id") val user_id: Int?,
    @SerializedName("user_name") val user_name: String?,
    val nama_lengkap: String?,
    val email: String?,
    val role: String?,
    @SerializedName("cabang_id") val cabangId: Int? = null,
    @SerializedName("nama_cabang") val namaCabang: String? = null
)
