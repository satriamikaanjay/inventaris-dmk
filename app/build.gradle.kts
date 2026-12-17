import com.android.build.api.artifact.SingleArtifact
import com.android.build.api.variant.BuiltArtifactsLoader
import org.gradle.api.DefaultTask
import org.gradle.api.file.DirectoryProperty
import org.gradle.api.provider.Property
import org.gradle.api.tasks.Input
import org.gradle.api.tasks.InputDirectory
import org.gradle.api.tasks.Internal
import org.gradle.api.tasks.OutputDirectory
import org.gradle.api.tasks.PathSensitive
import org.gradle.api.tasks.PathSensitivity
import org.gradle.api.tasks.TaskAction
import java.io.File
import java.util.Properties

plugins {
    alias(libs.plugins.android.application)
}

// Membaca kredensial signing rilis dari file keystore.properties di root project (tidak di-commit ke Git)
val keystorePropertiesFile = rootProject.file("keystore.properties")
val keystoreProperties = Properties().apply {
    if (keystorePropertiesFile.isFile) {
        keystorePropertiesFile.inputStream().use { load(it) }
    }
}

android {
    // KUNCI IDENTITAS APLIKASI: Jangan pernah mengubah namespace & applicationId agar update APK tidak bentrok
    namespace = "com.example.aplikasi_inventaris_dmk"
    compileSdk {
        version = release(37)
    }

    defaultConfig {
        // PENTING: applicationId WAJIB tetap sama selamanya agar sideload update menimpa aplikasi lama tanpa uninstall
        applicationId = "com.example.aplikasi_inventaris_dmk"
        minSdk = 24
        targetSdk = 37
        versionCode = 11 // WAJIB dinaikkan (+1) setiap kali merilis update APK baru agar Android mengizinkan update!
        versionName = "1.0.10"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
    }

    signingConfigs {
        create("release") {
            val storeFilePath = keystoreProperties.getProperty("storeFile")?.trim()
            if (!storeFilePath.isNullOrEmpty()) {
                storeFile = rootProject.file(storeFilePath)
                storePassword = keystoreProperties.getProperty("storePassword")?.trim()
                keyAlias = keystoreProperties.getProperty("keyAlias")?.trim()
                keyPassword = keystoreProperties.getProperty("keyPassword")?.trim()
            }
        }
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("release")
            optimization {
                enable = false
            }
        }
    }

    buildFeatures {
        buildConfig = true
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }
}

/**
 * Task kompatibel AGP 9 & Configuration Cache untuk menyalin hasil build release
 * menjadi nama file APK statis (Aplikasi-Pengajuan_DMK.apk) untuk kebutuhan link download / QR Code.
 */
abstract class CopyStaticReleaseApkTask : DefaultTask() {
    @get:InputDirectory
    @get:PathSensitive(PathSensitivity.RELATIVE)
    abstract val apkFolder: DirectoryProperty

    @get:OutputDirectory
    abstract val outputDirectory: DirectoryProperty

    @get:Input
    abstract val staticFileName: Property<String>

    @get:Internal
    abstract val builtArtifactsLoader: Property<BuiltArtifactsLoader>

    @TaskAction
    fun copyStaticApk() {
        val outDir = outputDirectory.get().asFile
        outDir.deleteRecursively()
        outDir.mkdirs()

        val builtArtifacts = builtArtifactsLoader.get().load(apkFolder.get())
            ?: throw IllegalStateException("Gagal memuat artefak APK release dari ${apkFolder.get().asFile}")

        val mainArtifact = builtArtifacts.elements.firstOrNull()
            ?: throw IllegalStateException("Tidak ditemukan file APK pada hasil build release.")

        val targetFile = File(outDir, staticFileName.get())
        File(mainArtifact.outputFile).copyTo(targetFile, overwrite = true)
        logger.lifecycle("Static Release APK berhasil disiapkan: ${targetFile.absolutePath}")
    }
}

androidComponents {
    onVariants(selector().withBuildType("release")) { variant ->
        val variantCapitalized = variant.name.replaceFirstChar {
            if (it.isLowerCase()) it.titlecase() else it.toString()
        }
        val copyStaticApkTask = tasks.register<CopyStaticReleaseApkTask>("copyStaticApkFor$variantCapitalized") {
            outputDirectory.set(layout.buildDirectory.dir("outputs/apk/sideload"))
            staticFileName.set("Aplikasi-Pengajuan_DMK.apk")
            builtArtifactsLoader.set(variant.artifacts.getBuiltArtifactsLoader())
        }
        variant.artifacts
            .use(copyStaticApkTask)
            .wiredWith { it.apkFolder }
            .toListenTo(SingleArtifact.APK)
    }
}

dependencies {
    implementation(libs.androidx.appcompat)
    implementation(libs.androidx.core.ktx)
    implementation(libs.material)
    testImplementation(libs.junit)
    androidTestImplementation(libs.androidx.espresso.core)
    androidTestImplementation(libs.androidx.junit)
    implementation("com.squareup.retrofit2:retrofit:2.9.0")
    implementation("com.squareup.retrofit2:converter-gson:2.9.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.11.0")

    // --- RECYCLERVIEW & SWIPEREFRESH ---
    implementation("androidx.recyclerview:recyclerview:1.3.2")
    implementation("androidx.swiperefreshlayout:swiperefreshlayout:1.1.0")

    // --- TAMBAHAN DEPENDENSI CAMERAX & ML KIT ---
    val cameraxVersion = "1.3.1"
    implementation("androidx.camera:camera-core:$cameraxVersion")
    implementation("androidx.camera:camera-camera2:$cameraxVersion")
    implementation("androidx.camera:camera-lifecycle:$cameraxVersion")
    implementation("androidx.camera:camera-view:$cameraxVersion")
    implementation("com.google.mlkit:barcode-scanning:17.3.0")
}