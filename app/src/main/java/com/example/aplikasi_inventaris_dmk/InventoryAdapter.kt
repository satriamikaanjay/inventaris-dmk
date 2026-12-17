package com.example.aplikasi_inventaris_dmk

import android.graphics.Color
import android.graphics.Typeface
import android.text.TextUtils
import android.view.Gravity
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.TextView
import androidx.cardview.widget.CardView
import androidx.recyclerview.widget.RecyclerView
import com.example.aplikasi_inventaris_dmk.network.AssetItem

data class UnusedAssetSummary(
    val namaAset: String,
    val unusedCount: Int,
    val totalCount: Int,
    val kategori: String? = null
)

class InventoryAdapter(
    private var items: List<AssetItem>,
    private val onItemClick: (AssetItem) -> Unit,
    private val onUnusedAssetClick: (UnusedAssetSummary) -> Unit = {},
    private val onToggleOnlyUnusedClick: () -> Unit = {},
    private val onToggleExpandUnusedClick: () -> Unit = {}
) : RecyclerView.Adapter<RecyclerView.ViewHolder>() {

    companion object {
        const val VIEW_TYPE_HEADER = 0
        const val VIEW_TYPE_ITEM = 1
        private const val COLLAPSED_MAX_ROWS = 5
    }

    private var unusedSummaries: List<UnusedAssetSummary> = emptyList()
    private var unusedScopeLabel: String = "Semua Kategori"
    private var totalUnusedCount: Int = 0
    private var selectedNamaAset: String? = null
    private var onlyUnusedActive: Boolean = false
    private var isUnusedExpanded: Boolean = false
    private var showHeader: Boolean = false
    private var userCabangName: String? = null

    class HeaderViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val tvUnusedSectionBadge: TextView = itemView.findViewById(R.id.tvUnusedSectionBadge)
        val tvUnusedScopeInfo: TextView = itemView.findViewById(R.id.tvUnusedScopeInfo)
        val tvUnusedTotalBadge: TextView = itemView.findViewById(R.id.tvUnusedTotalBadge)
        val llUnusedAssetRows: LinearLayout = itemView.findViewById(R.id.llUnusedAssetRows)
        val tvUnusedEmptyRows: TextView = itemView.findViewById(R.id.tvUnusedEmptyRows)
        val btnToggleUnusedExpand: TextView = itemView.findViewById(R.id.btnToggleUnusedExpand)
        val tvAllSectionLabel: TextView = itemView.findViewById(R.id.tvAllSectionLabel)
    }

    class ItemViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val cardItemRoot: CardView = itemView.findViewById(R.id.cardItemRoot)
        val layoutCardTop: View = itemView.findViewById(R.id.layoutCardTop)
        val ivItemPhoto: ImageView = itemView.findViewById(R.id.ivItemPhoto)
        val tvZoomFotoHint: TextView = itemView.findViewById(R.id.tvZoomFotoHint)
        val tvCategoryTag: TextView = itemView.findViewById(R.id.tvCategoryTag)
        val tvUnitBadge: TextView = itemView.findViewById(R.id.tvUnitBadge)
        val ivItemIcon: ImageView = itemView.findViewById(R.id.ivItemIcon)
        val tvItemName: TextView = itemView.findViewById(R.id.tvItemName)
        val tvItemSubtitle: TextView = itemView.findViewById(R.id.tvItemSubtitle)
        val tvItemLocation: TextView = itemView.findViewById(R.id.tvItemLocation)
        val tvItemStatus: TextView = itemView.findViewById(R.id.tvItemStatus)
        val tvItemUnit: TextView = itemView.findViewById(R.id.tvItemUnit)
    }

    fun isHeaderPosition(position: Int): Boolean = showHeader && position == 0

    override fun getItemViewType(position: Int): Int {
        return if (isHeaderPosition(position)) VIEW_TYPE_HEADER else VIEW_TYPE_ITEM
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): RecyclerView.ViewHolder {
        val inflater = LayoutInflater.from(parent.context)
        return if (viewType == VIEW_TYPE_HEADER) {
            val view = inflater.inflate(R.layout.item_inventory_unused_header, parent, false)
            HeaderViewHolder(view)
        } else {
            val view = inflater.inflate(R.layout.item_inventory_card, parent, false)
            ItemViewHolder(view)
        }
    }

    override fun getItemCount(): Int {
        return items.size + if (showHeader) 1 else 0
    }

    override fun onBindViewHolder(holder: RecyclerView.ViewHolder, position: Int) {
        if (holder is HeaderViewHolder) {
            bindHeader(holder)
        } else if (holder is ItemViewHolder) {
            val itemIndex = if (showHeader) position - 1 else position
            if (itemIndex in items.indices) {
                bindItem(holder, items[itemIndex])
            }
        }
    }

    private fun bindHeader(holder: HeaderViewHolder) {
        val context = holder.itemView.context
        val density = context.resources.displayMetrics.density
        val dp = { v: Int -> (v * density).toInt() }

        holder.tvUnusedScopeInfo.text = unusedScopeLabel
        holder.tvUnusedTotalBadge.text = "Sisa: $totalUnusedCount"

        if (onlyUnusedActive) {
            holder.tvUnusedSectionBadge.text = "Aset Tidak Terpakai ✓"
            holder.tvUnusedSectionBadge.setBackgroundResource(R.drawable.bg_btn_blue_square)
            holder.tvUnusedSectionBadge.setTextColor(Color.WHITE)
        } else {
            holder.tvUnusedSectionBadge.text = "Aset Tidak Terpakai"
            holder.tvUnusedSectionBadge.setBackgroundResource(R.drawable.bg_badge_orange)
            holder.tvUnusedSectionBadge.setTextColor(Color.parseColor("#E65100"))
        }

        holder.tvUnusedSectionBadge.setOnClickListener {
            onToggleOnlyUnusedClick()
        }

        holder.llUnusedAssetRows.removeAllViews()

        if (unusedSummaries.isEmpty()) {
            holder.tvUnusedEmptyRows.visibility = View.VISIBLE
            holder.btnToggleUnusedExpand.visibility = View.GONE
        } else {
            holder.tvUnusedEmptyRows.visibility = View.GONE
            val visibleList = if (isUnusedExpanded || unusedSummaries.size <= COLLAPSED_MAX_ROWS) {
                unusedSummaries
            } else {
                unusedSummaries.take(COLLAPSED_MAX_ROWS)
            }

            visibleList.forEachIndexed { idx, summary ->
                val isSelected = selectedNamaAset != null &&
                    summary.namaAset.equals(selectedNamaAset, ignoreCase = true)

                val row = LinearLayout(context).apply {
                    orientation = LinearLayout.HORIZONTAL
                    gravity = Gravity.CENTER_VERTICAL
                    isClickable = true
                    isFocusable = true
                    setPadding(dp(8), dp(7), dp(8), dp(7))
                    if (isSelected) {
                        setBackgroundResource(R.drawable.bg_nik_badge)
                    } else {
                        setBackgroundColor(Color.TRANSPARENT)
                    }
                    setOnClickListener { onUnusedAssetClick(summary) }
                }

                val tvName = TextView(context).apply {
                    layoutParams = LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f).also {
                        it.marginEnd = dp(8)
                    }
                    text = if (isSelected) "✓ ${summary.namaAset}" else summary.namaAset
                    textSize = 12.5f
                    maxLines = 1
                    ellipsize = TextUtils.TruncateAt.END
                    setTypeface(null, if (isSelected || summary.unusedCount > 0) Typeface.BOLD else Typeface.NORMAL)
                    setTextColor(
                        if (isSelected) Color.parseColor("#1C4E8F")
                        else if (summary.unusedCount > 0) Color.parseColor("#0F172A")
                        else Color.parseColor("#475569")
                    )
                }

                val tvCount = TextView(context).apply {
                    text = if (summary.unusedCount > 0) {
                        "+(${summary.unusedCount}) • Ajukan ›"
                    } else {
                        "+(0) • Pengadaan ›"
                    }
                    textSize = 11f
                    setTypeface(null, Typeface.BOLD)
                    setPadding(dp(8), dp(2), dp(8), dp(2))
                    if (summary.unusedCount > 0) {
                        setBackgroundResource(R.drawable.bg_badge_green)
                        setTextColor(Color.parseColor("#2E7D32"))
                    } else {
                        setBackgroundResource(R.drawable.bg_badge_orange)
                        setTextColor(Color.parseColor("#C2410C"))
                    }
                }

                row.addView(tvName)
                row.addView(tvCount)
                holder.llUnusedAssetRows.addView(row)

                if (idx < visibleList.lastIndex) {
                    val divider = View(context).apply {
                        layoutParams = LinearLayout.LayoutParams(
                            LinearLayout.LayoutParams.MATCH_PARENT,
                            dp(1)
                        )
                        setBackgroundColor(Color.parseColor("#F1F5F9"))
                    }
                    holder.llUnusedAssetRows.addView(divider)
                }
            }

            if (unusedSummaries.size > COLLAPSED_MAX_ROWS) {
                holder.btnToggleUnusedExpand.visibility = View.VISIBLE
                holder.btnToggleUnusedExpand.text = if (isUnusedExpanded) {
                    "Tampilkan Lebih Sedikit ▲"
                } else {
                    "Lihat Semua (${unusedSummaries.size} Nama Aset) ▼"
                }
                holder.btnToggleUnusedExpand.setOnClickListener {
                    onToggleExpandUnusedClick()
                }
            } else {
                holder.btnToggleUnusedExpand.visibility = View.GONE
            }
        }

        val rawBranchTag = userCabangName?.trim()?.takeIf { it.isNotBlank() }
        val isHeadOffice = rawBranchTag != null && (
            rawBranchTag.equals("HO", ignoreCase = true) ||
                rawBranchTag.equals("Head Office", ignoreCase = true) ||
                rawBranchTag.equals("Kantor Pusat", ignoreCase = true)
            )
        val branchPrefix = when {
            rawBranchTag == null -> null
            isHeadOffice -> "ASET HEAD OFFICE"
            else -> "ASET CABANG ${rawBranchTag.uppercase()}"
        }
        holder.tvAllSectionLabel.text = when {
            branchPrefix != null && onlyUnusedActive -> "$branchPrefix • TIDAK TERPAKAI (${items.size})"
            branchPrefix != null && !selectedNamaAset.isNullOrBlank() -> "$branchPrefix • $selectedNamaAset (${items.size})"
            branchPrefix != null -> "$branchPrefix (${items.size})"
            onlyUnusedActive -> "ASET TIDAK TERPAKAI (${items.size})"
            !selectedNamaAset.isNullOrBlank() -> "ALL • ${selectedNamaAset} (${items.size})"
            else -> "ALL (${items.size})"
        }
    }

    private fun bindItem(holder: ItemViewHolder, item: AssetItem) {
        val context = holder.itemView.context

        // Nama Aset
        val name = item.namaAset ?: "Aset #${item.kodeAset ?: "-"}"
        holder.tvItemName.text = name

        // Kategori
        val kategori = item.kategori ?: "Umum"
        holder.tvCategoryTag.text = kategori

        // Jumlah Unit (Menampilkan angka dari database)
        val totalUnit = item.unit ?: 1
        holder.tvUnitBadge.text = "$totalUnit Unit"
        holder.tvItemUnit.text = "$totalUnit Unit"

        // Subtitle (Kode Aset & Merk dari database)
        val kode = item.kodeAset ?: "-"
        val subtitle = StringBuilder("Kode: $kode")
        var displayMerk = item.merk?.trim()
        val rawSpecs = item.spesifikasi?.trim() ?: ""
        if ((displayMerk.isNullOrBlank() || displayMerk == "-") && rawSpecs.contains("| Seri:")) {
            val ext = rawSpecs.substringBefore("|").trim()
            if (ext.isNotBlank() && ext != "-") displayMerk = ext
        }
        if (!displayMerk.isNullOrBlank() && displayMerk != "-") {
            subtitle.append(" • ").append(displayMerk)
        }
        holder.tvItemSubtitle.text = subtitle.toString()

        // Lokasi Aset (Cabang & Ruangan)
        val cabStr = item.cabang?.trim()?.takeIf { it.isNotEmpty() && it != "-" }
        val ruangStr = (item.ruangan?.trim()?.takeIf { it.isNotEmpty() && it != "-" })
            ?: (item.lokasi?.trim()?.takeIf { it.isNotEmpty() && it != "-" })
        holder.tvItemLocation.text = when {
            cabStr != null && ruangStr != null -> "Cabang: $cabStr • Ruangan: $ruangStr"
            cabStr != null -> "Cabang: $cabStr"
            ruangStr != null -> "Ruangan: $ruangStr"
            else -> "-"
        }

        // Status Aset & Pewarnaan Badge (Baik, Rusak Ringan, Rusak Sedang, Rusak Berat)
        val statusRaw = (item.statusRaw ?: item.status ?: "Baik").trim()
        val statusUpper = statusRaw.uppercase()
        val statusShort = when {
            statusUpper.contains("RUSAK BERAT") || statusUpper.contains("RUSAK PARAH") -> "RUSAK BERAT"
            statusUpper.contains("RUSAK SEDANG") -> "RUSAK SEDANG"
            statusUpper.contains("RUSAK RINGAN") -> "RUSAK RINGAN"
            statusUpper.contains("RUSAK") || statusUpper.contains("PERBAIKAN") -> "RUSAK"
            statusUpper.contains("DIPINJAM") || statusUpper.contains("PINJAM") -> "DIPINJAM"
            statusUpper.contains("HILANG") -> "HILANG"
            statusUpper.contains("BAIK") -> "BAIK"
            statusUpper.contains("TERSEDIA") -> "TERSEDIA"
            else -> statusRaw.take(12)
        }
        holder.tvItemStatus.text = statusShort

        when {
            statusUpper.contains("RUSAK BERAT") || statusUpper.contains("HILANG") || statusUpper.contains("RUSAK PARAH") -> {
                holder.tvItemStatus.setBackgroundResource(R.drawable.bg_badge_red)
                holder.tvItemStatus.setTextColor(Color.parseColor("#C62828"))
            }
            statusUpper.contains("RUSAK") || statusUpper.contains("PERBAIKAN") || statusUpper.contains("DIPINJAM") -> {
                holder.tvItemStatus.setBackgroundResource(R.drawable.bg_badge_orange)
                holder.tvItemStatus.setTextColor(Color.parseColor("#E65100"))
            }
            else -> {
                holder.tvItemStatus.setBackgroundResource(R.drawable.bg_badge_green)
                holder.tvItemStatus.setTextColor(Color.parseColor("#2E7D32"))
            }
        }

        // Ikon fallback berdasarkan kategori / nama barang
        val checkStr = (name + " " + kategori).lowercase()
        when {
            checkStr.contains("kendaraan") || checkStr.contains("mobil") || checkStr.contains("motor") ->
                holder.ivItemIcon.setImageResource(android.R.drawable.ic_menu_directions)
            checkStr.contains("elektronik") || checkStr.contains("laptop") || checkStr.contains("komputer") ||
                    checkStr.contains("printer") || checkStr.contains("timbangan") ->
                holder.ivItemIcon.setImageResource(android.R.drawable.ic_menu_slideshow)
            checkStr.contains("kamera") || checkStr.contains("proyektor") || checkStr.contains("cctv") ->
                holder.ivItemIcon.setImageResource(android.R.drawable.ic_menu_camera)
            checkStr.contains("mouse") || checkStr.contains("keyboard") || checkStr.contains("aksesoris") ->
                holder.ivItemIcon.setImageResource(android.R.drawable.ic_menu_recent_history)
            checkStr.contains("furniture") || checkStr.contains("meja") || checkStr.contains("kursi") ->
                holder.ivItemIcon.setImageResource(android.R.drawable.ic_menu_edit)
            else ->
                holder.ivItemIcon.setImageResource(android.R.drawable.ic_menu_agenda)
        }

        // Reset state foto sebelum memuat (mencegah flicker saat scroll RecyclerView)
        holder.ivItemPhoto.setImageDrawable(null)
        holder.ivItemPhoto.visibility = View.GONE
        holder.tvZoomFotoHint.visibility = View.GONE
        holder.ivItemIcon.visibility = View.VISIBLE
        holder.tvCategoryTag.background = null
        holder.tvCategoryTag.setTextColor(Color.parseColor("#1C4E8F"))
        holder.layoutCardTop.setOnClickListener { onItemClick(item) }

        if (PhotoLoader.hasPhoto(item.fotoBarang, item.fotoUrl)) {
            val previewSubtitle = "Kode: $kode • $kategori"
            val openPreview = View.OnClickListener {
                PhotoLoader.showImagePreviewPopup(
                    context = context,
                    title = name,
                    subtitle = previewSubtitle,
                    fotoBarang = item.fotoBarang,
                    fotoUrl = item.fotoUrl
                )
            }
            PhotoLoader.loadInto(
                context = context,
                imageView = holder.ivItemPhoto,
                fotoBarang = item.fotoBarang,
                fotoUrl = item.fotoUrl,
                maxDimPx = 420,
                onLoaded = {
                    holder.ivItemPhoto.visibility = View.VISIBLE
                    holder.tvZoomFotoHint.visibility = View.VISIBLE
                    holder.ivItemIcon.visibility = View.GONE
                    holder.tvCategoryTag.setBackgroundResource(R.drawable.bg_photo_badge_dark)
                    holder.tvCategoryTag.setTextColor(Color.WHITE)
                    holder.layoutCardTop.setOnClickListener(openPreview)
                },
                onFailed = {
                    holder.ivItemPhoto.visibility = View.GONE
                    holder.tvZoomFotoHint.visibility = View.GONE
                    holder.ivItemIcon.visibility = View.VISIBLE
                    holder.tvCategoryTag.background = null
                    holder.tvCategoryTag.setTextColor(Color.parseColor("#1C4E8F"))
                    holder.layoutCardTop.setOnClickListener { onItemClick(item) }
                }
            )
        }

        // Aksi klik card item (area info bawah) -> buka Detail Aset
        holder.cardItemRoot.setOnClickListener { onItemClick(item) }
    }

    fun updateData(
        newItems: List<AssetItem>,
        newUnusedSummaries: List<UnusedAssetSummary>,
        scopeLabel: String,
        totalUnused: Int,
        activeNamaAset: String?,
        onlyUnused: Boolean,
        expanded: Boolean,
        hasHeader: Boolean,
        userCabangName: String? = null
    ) {
        items = newItems
        unusedSummaries = newUnusedSummaries
        unusedScopeLabel = scopeLabel
        totalUnusedCount = totalUnused
        selectedNamaAset = activeNamaAset
        onlyUnusedActive = onlyUnused
        isUnusedExpanded = expanded
        showHeader = hasHeader
        this.userCabangName = userCabangName
        notifyDataSetChanged()
    }
}
