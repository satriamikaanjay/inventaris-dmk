package com.example.aplikasi_inventaris_dmk.network

import java.util.Locale

/**
 * Helper terpusat untuk menentukan cakupan lokasi/cabang user di APK:
 * - Akun cabang (Bali, Batu, Juanda, Tower, dll.) hanya melihat aset cabangnya sendiri.
 * - Akun Head Office / semua divisi (HRD, Finance, IT, GA, Marketing, Operasional, dll.)
 *   otomatis dikunci ke "Head Office" (HO) agar di APK hanya melihat aset dari Head Office.
 */
object BranchScopeHelper {

    const val HEAD_OFFICE_NAME = "Head Office"

    private val headOfficeAliases = setOf(
        "ho",
        "h.o",
        "h.o.",
        "head office",
        "headoffice",
        "head-office",
        "kantor pusat",
        "pusat"
    )

    private val adminRoles = setOf(
        "admin",
        "masteradmin",
        "master_admin",
        "superadmin",
        "super_admin",
        "developer"
    )

    val knownRegionalBranches = listOf(
        "Bali",
        "Batu",
        "Juanda",
        "Kediri",
        "KOE",
        "Labuan Bajo",
        "Perak",
        "Semarang",
        "Solo",
        "Tower",
        "YIA",
        "Yogyakarta"
    )

    fun normalizeKey(raw: String?): String {
        val cleaned = (raw ?: "").trim()
            .lowercase(Locale.ROOT)
            .replace(Regex("^cabang\\s+"), "")
            .replace(Regex("\\s+"), " ")
        return when {
            cleaned.isEmpty() || cleaned == "-" -> ""
            cleaned in headOfficeAliases -> "head office"
            else -> cleaned
        }
    }

    fun isHeadOffice(raw: String?): Boolean {
        return normalizeKey(raw) == "head office"
    }

    fun canonicalDisplay(raw: String?): String {
        val trimmed = (raw ?: "").trim()
        if (trimmed.isEmpty() || trimmed == "-") return ""
        return if (isHeadOffice(trimmed)) HEAD_OFFICE_NAME else trimmed
    }

    fun isAdminRole(role: String?): Boolean {
        val norm = (role ?: "").trim()
            .lowercase(Locale.ROOT)
            .replace(" ", "_")
            .replace("-", "_")
        return norm in adminRoles
    }

    /**
     * Menentukan cabang/lokasi efektif user untuk filter aset & pengajuan di APK.
     * - Jika server/sesi sudah memberi nama cabang, gunakan versi kanonisnya.
     * - Jika belum ada dan bukan admin:
     *   1) Cocokkan kata utuh nama cabang regional pada nama/email user.
     *   2) Jika tidak cocok cabang regional (berarti akun divisi seperti HRD, Finance, IT, dll.
     *      atau akun HO), otomatis kunci ke Head Office.
     */
    fun resolveEffectiveBranchName(
        rawCabangName: String?,
        userName: String?,
        userEmail: String?,
        userRole: String?,
        knownBranches: Collection<String> = emptyList()
    ): String? {
        val explicit = canonicalDisplay(rawCabangName)
        if (explicit.isNotBlank()) {
            return explicit
        }

        if (isAdminRole(userRole)) {
            return null
        }

        val haystack = "${userName.orEmpty()} ${userEmail.orEmpty()}".trim().lowercase(Locale.ROOT)
        if (haystack.isNotBlank()) {
            val candidates = (knownRegionalBranches + knownBranches)
                .map { it.trim() }
                .filter { it.isNotBlank() && it != "-" && !isHeadOffice(it) }
                .distinctBy { normalizeKey(it) }

            val matched = candidates.filter { branch ->
                val lowerBranch = branch.lowercase(Locale.ROOT)
                val pattern = Regex("(^|[^a-z0-9])${Regex.escape(lowerBranch)}([^a-z0-9]|$)")
                pattern.containsMatchIn(haystack)
            }
            if (matched.size == 1) {
                return matched.first()
            }
        }

        // Semua akun divisi (HRD, Finance, IT, GA, Marketing, Operasional, dll.) otomatis terkunci ke Head Office
        return HEAD_OFFICE_NAME
    }

    fun formatLocationLabel(branchName: String?): String {
        val clean = canonicalDisplay(branchName)
        return when {
            clean.isBlank() -> ""
            isHeadOffice(clean) -> HEAD_OFFICE_NAME
            else -> "Cabang $clean"
        }
    }
}
