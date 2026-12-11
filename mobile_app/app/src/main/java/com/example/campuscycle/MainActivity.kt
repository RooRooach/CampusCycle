package com.example.campuscycle

import android.annotation.SuppressLint
import android.content.Context
import android.media.AudioManager
import android.media.ToneGenerator
import android.os.Bundle
import android.view.MotionEvent
import android.webkit.WebView
import android.webkit.WebViewClient
import android.view.ViewGroup
import android.webkit.WebChromeClient
import android.webkit.WebSettings
import android.widget.Toast
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import com.example.campuscycle.ui.theme.CampusCycleTheme
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject
import java.io.BufferedReader
import java.io.InputStreamReader
import java.io.OutputStreamWriter
import java.net.HttpURLConnection
import java.net.URL

// Brand Colors (matching your CampusCycle logo)
private val LogoNavy = Color(0xFF1B365D)
private val BrandNavy = Color(0xFF152A4A)
private val BrandNavyDark = Color(0xFF0F203A)
private val BrandOrange = Color(0xFFDD631B)
private val StatusVacant = Color(0xFF10B981)
private val StatusAlert = Color(0xFFDC2626)
private val BgPage = Color(0xFFF4F6F9)

enum class UserRole(val label: String) {
    CYCLIST("Cyclist"),
    ADMIN("Admin"),
    SECURITY("Security")
}

data class LoggedInUser(
    val schoolId: String,
    val name: String,
    val role: UserRole
) {
    val isPrivileged: Boolean get() = role == UserRole.ADMIN || role == UserRole.SECURITY
}

data class SlotSummary(
    val total: Int = 0,
    val vacant: Int = 0,
    val occupied: Int = 0,
    val alert: Int = 0
)

data class RackSlot(
    val id: Int,
    val slotCode: String,
    val rackName: String,
    val status: String,
    val riderName: String,
    val riderSchoolId: String,
    val rfidUid: String,
    val bikeModel: String
)

data class SecurityAlertItem(
    val id: Int,
    val slotCode: String,
    val alertType: String,
    val riderInfo: String,
    val createdAt: String,
    val resolvedAt: String
)

data class BicycleItem(
    val id: Int,
    val schoolId: String,
    val ownerName: String,
    val rfidUid: String,
    val bikeModel: String,
    val color: String
)

data class ParkingLogItem(
    val id: Int,
    val slotCode: String,
    val cyclist: String,
    val rfidUid: String,
    val timeIn: String,
    val timeOut: String
)

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            CampusCycleTheme {
                CampusCycleRoot()
            }
        }
    }
}

@Composable
fun CampusCycleLogoBadge(modifier: Modifier = Modifier) {
    Surface(
        color = Color.White,
        shape = RoundedCornerShape(10.dp),
        border = BorderStroke(1.dp, Color(0xFFE2E8F0)),
        shadowElevation = 2.dp,
        modifier = modifier
    ) {
        Canvas(
            modifier = Modifier
                .padding(horizontal = 7.dp, vertical = 5.dp)
                .size(width = 48.dp, height = 30.dp)
        ) {
            val s = minOf(size.width / 116f, size.height / 74f)
            // Rear C wheel (Navy #1B365D)
            drawArc(
                color = LogoNavy,
                startAngle = 28f,
                sweepAngle = 304f,
                useCenter = false,
                topLeft = Offset((29f - 18.5f) * s, (48f - 18.5f) * s),
                size = Size(37f * s, 37f * s),
                style = Stroke(width = 6.2f * s, cap = StrokeCap.Butt)
            )
            drawCircle(color = LogoNavy, radius = 3.3f * s, center = Offset(29f * s, 48f * s))

            // Front C wheel (Burnt Orange #DD631B)
            drawArc(
                color = BrandOrange,
                startAngle = 28f,
                sweepAngle = 304f,
                useCenter = false,
                topLeft = Offset((86f - 18.5f) * s, (48f - 18.5f) * s),
                size = Size(37f * s, 37f * s),
                style = Stroke(width = 6.2f * s, cap = StrokeCap.Butt)
            )
            drawCircle(color = LogoNavy, radius = 3.3f * s, center = Offset(86f * s, 48f * s))

            // Frame
            val fw = 3.5f * s
            drawLine(LogoNavy, Offset(29f * s, 48f * s), Offset(54f * s, 49f * s), fw, StrokeCap.Round)
            drawLine(LogoNavy, Offset(29f * s, 48f * s), Offset(45f * s, 27f * s), fw, StrokeCap.Round)
            drawLine(LogoNavy, Offset(54f * s, 49f * s), Offset(43f * s, 21f * s), fw, StrokeCap.Round)
            drawLine(LogoNavy, Offset(45f * s, 27f * s), Offset(65f * s, 21f * s), fw, StrokeCap.Round)
            drawLine(LogoNavy, Offset(54f * s, 49f * s), Offset(65f * s, 21f * s), fw, StrokeCap.Round)
            // Saddle
            drawLine(LogoNavy, Offset(38.5f * s, 22.5f * s), Offset(46.5f * s, 19f * s), 4f * s, StrokeCap.Round)
            // Front fork & handlebar
            drawLine(LogoNavy, Offset(62f * s, 15f * s), Offset(86f * s, 48f * s), fw, StrokeCap.Round)
            drawLine(LogoNavy, Offset(58f * s, 17f * s), Offset(67f * s, 13f * s), 4f * s, StrokeCap.Round)
        }
    }
}

private fun JSONObject.safeStr(key: String): String =
    if (isNull(key)) "" else optString(key, "")

private fun buildApiBaseUrl(rawInput: String): String {
    val trimmed = rawInput.trim().removeSuffix("/")
    if (trimmed.isEmpty()) return "http://192.168.254.109:8000/api"
    val withScheme = if (trimmed.startsWith("http://") || trimmed.startsWith("https://")) {
        trimmed
    } else {
        val hostPort = if (trimmed.contains(":")) trimmed else "$trimmed:8000"
        "http://$hostPort"
    }
    return if (withScheme.endsWith("/api")) withScheme else "$withScheme/api"
}

private suspend fun apiRequest(
    urlString: String,
    method: String = "GET",
    jsonBody: JSONObject? = null
): Pair<Int, String> = withContext(Dispatchers.IO) {
    val conn = (URL(urlString).openConnection() as HttpURLConnection).apply {
        requestMethod = method
        connectTimeout = 4000
        readTimeout = 5000
        setRequestProperty("Accept", "application/json")
        if (jsonBody != null) {
            setRequestProperty("Content-Type", "application/json")
            doOutput = true
        }
    }
    try {
        if (jsonBody != null) {
            OutputStreamWriter(conn.outputStream).use { it.write(jsonBody.toString()) }
        }
        val code = conn.responseCode
        val stream = if (code in 200..299) conn.inputStream else conn.errorStream
        val text = stream?.let { BufferedReader(InputStreamReader(it)).readText() } ?: ""
        code to text
    } finally {
        conn.disconnect()
    }
}

private fun parseSlots(jsonStr: String): Pair<SlotSummary, List<RackSlot>> {
    val root = JSONObject(jsonStr)
    val sumObj = root.optJSONObject("summary") ?: JSONObject()
    val summary = SlotSummary(
        total = sumObj.optInt("total", 0),
        vacant = sumObj.optInt("vacant", 0),
        occupied = sumObj.optInt("occupied", 0),
        alert = sumObj.optInt("alert", 0)
    )
    val arr = root.optJSONArray("slots") ?: JSONArray()
    val list = mutableListOf<RackSlot>()
    for (i in 0 until arr.length()) {
        val s = arr.getJSONObject(i)
        val activeLog = s.optJSONObject("active_log")
        val bike = activeLog?.optJSONObject("bicycle")
        val user = bike?.optJSONObject("user")
        list.add(
            RackSlot(
                id = s.optInt("id", i),
                slotCode = s.safeStr("slot_code"),
                rackName = s.safeStr("rack_name"),
                status = s.safeStr("status").ifEmpty { "vacant" },
                riderName = user?.safeStr("name") ?: "",
                riderSchoolId = user?.safeStr("school_id") ?: "",
                rfidUid = bike?.safeStr("rfid_uid") ?: "",
                bikeModel = bike?.safeStr("bike_model") ?: ""
            )
        )
    }
    return summary to list
}

private fun parseAlerts(jsonStr: String): Pair<SecurityAlertItem?, List<SecurityAlertItem>> {
    val root = JSONObject(jsonStr)
    fun toAlert(a: JSONObject): SecurityAlertItem {
        val slot = a.optJSONObject("slot")
        val bike = a.optJSONObject("bicycle")
        val user = bike?.optJSONObject("user")
        val rider = if (user != null) {
            "${user.safeStr("name")} (${user.safeStr("school_id")}) • ${bike.safeStr("bike_model")}"
        } else "Unknown bicycle"
        return SecurityAlertItem(
            id = a.optInt("id", 0),
            slotCode = slot?.safeStr("slot_code")?.ifEmpty { "RACK-A1" } ?: "RACK-A1",
            alertType = a.safeStr("alert_type"),
            riderInfo = rider,
            createdAt = a.safeStr("created_at"),
            resolvedAt = a.safeStr("resolved_at")
        )
    }

    val latestObj = if (root.isNull("latest_unresolved")) null else root.optJSONObject("latest_unresolved")
    val latest = latestObj?.let { toAlert(it) }
    val arr = root.optJSONArray("alerts") ?: JSONArray()
    val list = (0 until arr.length()).map { toAlert(arr.getJSONObject(it)) }
    return latest to list
}

private fun parseBicycles(jsonStr: String): List<BicycleItem> {
    val arr = JSONObject(jsonStr).optJSONArray("bicycles") ?: JSONArray()
    return (0 until arr.length()).map { i ->
        val b = arr.getJSONObject(i)
        val u = b.optJSONObject("user")
        BicycleItem(
            id = b.optInt("id", 0),
            schoolId = u?.safeStr("school_id") ?: "",
            ownerName = u?.safeStr("name") ?: "",
            rfidUid = b.safeStr("rfid_uid"),
            bikeModel = b.safeStr("bike_model"),
            color = b.safeStr("color")
        )
    }
}

private fun parseLogs(jsonStr: String): List<ParkingLogItem> {
    val arr = JSONObject(jsonStr).optJSONArray("logs") ?: JSONArray()
    return (0 until arr.length()).map { i ->
        val l = arr.getJSONObject(i)
        val slot = l.optJSONObject("slot")
        val bike = l.optJSONObject("bicycle")
        val user = bike?.optJSONObject("user")
        ParkingLogItem(
            id = l.optInt("id", i),
            slotCode = slot?.safeStr("slot_code") ?: "",
            cyclist = if (user != null) "${user.safeStr("name")} (${user.safeStr("school_id")})" else "Unknown",
            rfidUid = bike?.safeStr("rfid_uid") ?: "",
            timeIn = l.safeStr("time_in"),
            timeOut = l.safeStr("time_out")
        )
    }
}

private fun shortTime(iso: String): String {
    if (iso.isEmpty()) return "-"
    return iso.replace("T", " ").substringBefore(".").take(19)
}

private suspend fun authenticateAccount(
    context: Context,
    serverHost: String,
    schoolId: String,
    password: String
): Pair<LoggedInUser?, String> {
    val cleanId = schoolId.trim().uppercase()
    if (cleanId.isEmpty() || password.isEmpty()) {
        return null to "Please enter both School ID and password."
    }

    // 1. Built-in Admin / Security / Demo Cyclist accounts
    if (password == "password123") {
        when (cleanId) {
            "2023-0001" -> return LoggedInUser("2023-0001", "Carl Hovan Chan", UserRole.CYCLIST) to ""
            "ADMIN-001" -> return LoggedInUser("ADMIN-001", "MSU-IIT Admin", UserRole.ADMIN) to ""
            "SEC-001" -> return LoggedInUser("SEC-001", "Campus Security", UserRole.SECURITY) to ""
        }
    }

    // 2. Check MySQL registered cyclists via GET /api/bicycles
    val prefs = context.getSharedPreferences("campuscycle_prefs", Context.MODE_PRIVATE)
    val savedPw = prefs.getString("pw_$cleanId", null)
    return try {
        val base = buildApiBaseUrl(serverHost)
        val (code, body) = apiRequest("$base/bicycles")
        if (code in 200..299) {
            val bikes = parseBicycles(body)
            val match = bikes.firstOrNull { it.schoolId.equals(cleanId, ignoreCase = true) }
            if (match == null) {
                null to "Account '$cleanId' not found in MySQL. Tap Sign Up below to register!"
            } else if (password == (savedPw ?: "password123") || password == "password123") {
                LoggedInUser(match.schoolId, match.ownerName, UserRole.CYCLIST) to ""
            } else {
                null to "Incorrect password for $cleanId."
            }
        } else {
            null to "Backend returned HTTP $code. Check ⚙ Server IP."
        }
    } catch (e: Exception) {
        null to "Cannot reach server ($serverHost). Tap ⚙ Server IP below."
    }
}

@Composable
fun CampusCycleRoot() {
    val context = LocalContext.current
    val prefs = remember { context.getSharedPreferences("campuscycle_prefs", Context.MODE_PRIVATE) }
    var serverHost by remember { mutableStateOf(prefs.getString("server_host", "127.0.0.1") ?: "127.0.0.1") }
    var currentUser by remember { mutableStateOf<LoggedInUser?>(null) }

    if (currentUser == null) {
        LoginScreen(
            serverHost = serverHost,
            onSaveHost = { newHost ->
                serverHost = newHost
                prefs.edit().putString("server_host", newHost).apply()
            },
            onLoginSuccess = { user -> currentUser = user }
        )
    } else {
        CampusCycleDashboard(
            user = currentUser!!,
            serverHost = serverHost,
            onSaveHost = { newHost ->
                serverHost = newHost
                prefs.edit().putString("server_host", newHost).apply()
            },
            onLogout = { currentUser = null }
        )
    }
}

@Composable
fun LoginScreen(
    serverHost: String,
    onSaveHost: (String) -> Unit,
    onLoginSuccess: (LoggedInUser) -> Unit
) {
    val context = LocalContext.current
    val prefs = remember { context.getSharedPreferences("campuscycle_prefs", Context.MODE_PRIVATE) }
    val scope = rememberCoroutineScope()

    var isSignUpMode by remember { mutableStateOf(false) }
    var schoolId by remember { mutableStateOf("2023-0001") }
    var password by remember { mutableStateOf("password123") }

    // Extra Sign-Up fields (saved to MySQL via POST /api/registry)
    var fullName by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var rfidUid by remember { mutableStateOf("") }
    var bikeModel by remember { mutableStateOf("") }
    var bikeColor by remember { mutableStateOf("") }

    var isLoading by remember { mutableStateOf(false) }
    var errorMsg by remember { mutableStateOf("") }
    var showIpDialog by remember { mutableStateOf(false) }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(BrandNavy)
            .statusBarsPadding()
            .verticalScroll(rememberScrollState())
            .padding(20.dp),
        verticalArrangement = Arrangement.Center,
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Card(
            colors = CardDefaults.cardColors(containerColor = Color.White),
            shape = RoundedCornerShape(20.dp),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(
                modifier = Modifier.padding(22.dp),
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                CampusCycleLogoBadge()
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("CAMPUS", color = LogoNavy, fontWeight = FontWeight.ExtraBold, fontSize = 22.sp)
                    Text("CYCLE", color = BrandOrange, fontWeight = FontWeight.ExtraBold, fontSize = 22.sp)
                }
                Text(
                    text = if (isSignUpMode) "Register Cyclist & Bicycle to MSU-IIT" else "MSU-IIT Smart Bicycle Parking & Anti-Theft",
                    color = Color(0xFF64748B),
                    fontSize = 12.sp
                )

                // Sign In / Sign Up Switch
                Row(
                    modifier = Modifier.fillMaxWidth().background(Color(0xFFF1F5F9), RoundedCornerShape(10.dp)).padding(4.dp),
                    horizontalArrangement = Arrangement.spacedBy(4.dp)
                ) {
                    listOf(false to "Sign In", true to "Sign Up").forEach { (mode, title) ->
                        Surface(
                            color = if (isSignUpMode == mode) BrandNavy else Color.Transparent,
                            shape = RoundedCornerShape(8.dp),
                            modifier = Modifier.weight(1f).clickable {
                                isSignUpMode = mode
                                errorMsg = ""
                                if (mode && schoolId == "2023-0001") {
                                    schoolId = ""
                                    password = ""
                                } else if (!mode && schoolId.isEmpty()) {
                                    schoolId = "2023-0001"
                                    password = "password123"
                                }
                            }
                        ) {
                            Box(contentAlignment = Alignment.Center, modifier = Modifier.padding(vertical = 8.dp)) {
                                Text(
                                    title,
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = if (isSignUpMode == mode) Color.White else BrandNavy
                                )
                            }
                        }
                    }
                }

                if (!isSignUpMode) {
                    Text(
                        text = "Quick Select Demo Role:",
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Bold,
                        color = Color(0xFF475569),
                        modifier = Modifier.align(Alignment.Start)
                    )
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        listOf(
                            "Cyclist" to "2023-0001",
                            "Admin" to "ADMIN-001",
                            "Security" to "SEC-001"
                        ).forEach { (label, id) ->
                            val selected = schoolId.equals(id, ignoreCase = true)
                            Surface(
                                color = if (selected) BrandOrange else Color(0xFFF1F5F9),
                                shape = RoundedCornerShape(8.dp),
                                modifier = Modifier
                                    .weight(1f)
                                    .clickable {
                                        schoolId = id
                                        password = "password123"
                                        errorMsg = ""
                                    }
                            ) {
                                Box(
                                    contentAlignment = Alignment.Center,
                                    modifier = Modifier.padding(vertical = 8.dp)
                                ) {
                                    Text(
                                        text = label,
                                        fontSize = 12.sp,
                                        fontWeight = FontWeight.Bold,
                                        color = if (selected) Color.White else BrandNavy
                                    )
                                }
                            }
                        }
                    }
                }

                if (errorMsg.isNotEmpty()) {
                    Surface(
                        color = Color(0xFFFEF2F2),
                        border = BorderStroke(1.dp, StatusAlert),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = errorMsg,
                            color = StatusAlert,
                            fontSize = 12.sp,
                            modifier = Modifier.padding(10.dp)
                        )
                    }
                }

                OutlinedTextField(
                    value = schoolId,
                    onValueChange = { schoolId = it; errorMsg = "" },
                    label = { Text("MSU-IIT School / Staff ID") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                if (isSignUpMode) {
                    OutlinedTextField(
                        value = fullName,
                        onValueChange = { fullName = it; errorMsg = "" },
                        label = { Text("Full Name") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = email,
                        onValueChange = { email = it; errorMsg = "" },
                        label = { Text("MSU-IIT Email") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = rfidUid,
                        onValueChange = { rfidUid = it; errorMsg = "" },
                        label = { Text("RFID Tag UID (e.g. AA:BB:CC:DD)") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        OutlinedTextField(
                            value = bikeModel,
                            onValueChange = { bikeModel = it; errorMsg = "" },
                            label = { Text("Bike Model") },
                            singleLine = true,
                            modifier = Modifier.weight(1f)
                        )
                        OutlinedTextField(
                            value = bikeColor,
                            onValueChange = { bikeColor = it; errorMsg = "" },
                            label = { Text("Color") },
                            singleLine = true,
                            modifier = Modifier.weight(1f)
                        )
                    }
                }

                OutlinedTextField(
                    value = password,
                    onValueChange = { password = it; errorMsg = "" },
                    label = { Text("Password") },
                    visualTransformation = PasswordVisualTransformation(),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                Button(
                    enabled = !isLoading,
                    onClick = {
                        scope.launch {
                            isLoading = true
                            errorMsg = ""
                            if (!isSignUpMode) {
                                val (user, err) = authenticateAccount(context, serverHost, schoolId, password)
                                if (user != null) {
                                    onLoginSuccess(user)
                                } else {
                                    errorMsg = err
                                }
                            } else {
                                val cleanId = schoolId.trim().uppercase()
                                if (cleanId.isEmpty() || fullName.isBlank() || email.isBlank() ||
                                    rfidUid.isBlank() || bikeModel.isBlank() || bikeColor.isBlank() || password.isEmpty()
                                ) {
                                    errorMsg = "Please fill in all fields."
                                } else {
                                    try {
                                        val base = buildApiBaseUrl(serverHost)
                                        val body = JSONObject().apply {
                                            put("school_id", cleanId)
                                            put("name", fullName.trim())
                                            put("email", email.trim())
                                            put("rfid_uid", rfidUid.trim().uppercase())
                                            put("bike_model", bikeModel.trim())
                                            put("color", bikeColor.trim())
                                        }
                                        val (code, resp) = apiRequest("$base/registry", "POST", body)
                                        if (code in 200..299) {
                                            prefs.edit().putString("pw_$cleanId", password).apply()
                                            Toast.makeText(context, "Registered & saved to MySQL!", Toast.LENGTH_SHORT).show()
                                            onLoginSuccess(LoggedInUser(cleanId, fullName.trim(), UserRole.CYCLIST))
                                        } else {
                                            val msg = try {
                                                JSONObject(resp).optString("message").ifEmpty { "Validation error" }
                                            } catch (_: Exception) { "Registration failed" }
                                            errorMsg = "HTTP $code: $msg"
                                        }
                                    } catch (e: Exception) {
                                        errorMsg = "Cannot reach backend ($serverHost). Check ⚙ Server IP."
                                    }
                                }
                            }
                            isLoading = false
                        }
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = if (isSignUpMode) BrandOrange else BrandNavy),
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.fillMaxWidth().height(48.dp)
                ) {
                    Text(
                        text = if (isLoading) "Please wait..." else if (isSignUpMode) "Sign Up & Register Bike" else "Sign In",
                        fontWeight = FontWeight.Bold,
                        fontSize = 15.sp
                    )
                }

                TextButton(onClick = { showIpDialog = true }) {
                    Text("⚙ Server IP: $serverHost", color = BrandOrange, fontSize = 12.sp)
                }
            }
        }
    }

    if (showIpDialog) {
        ServerIpDialog(
            currentHost = serverHost,
            onDismiss = { showIpDialog = false },
            onSave = {
                onSaveHost(it)
                showIpDialog = false
            }
        )
    }
}

@Composable
fun CampusCycleDashboard(
    user: LoggedInUser,
    serverHost: String,
    onSaveHost: (String) -> Unit,
    onLogout: () -> Unit
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()

    var showServerDialog by remember { mutableStateOf(false) }
    var selectedTab by remember { mutableIntStateOf(0) }
    var isOnline by remember { mutableStateOf(false) }
    var connectionError by remember { mutableStateOf("") }

    var summary by remember { mutableStateOf(SlotSummary()) }
    var slots by remember { mutableStateOf<List<RackSlot>>(emptyList()) }
    var slotsRawJson by remember { mutableStateOf("[]") }
    var activeAlert by remember { mutableStateOf<SecurityAlertItem?>(null) }
    var alerts by remember { mutableStateOf<List<SecurityAlertItem>>(emptyList()) }
    var bicycles by remember { mutableStateOf<List<BicycleItem>>(emptyList()) }
    var logs by remember { mutableStateOf<List<ParkingLogItem>>(emptyList()) }

    var lastBeepedAlertId by remember { mutableIntStateOf(-1) }
    var lastSeenScanTime by remember { mutableStateOf("") }
    var detectedUidStatus by remember { mutableStateOf("Tap an RFID card on empty RACK-A1 to auto-fill") }
    var regRfid by remember { mutableStateOf("") }

    suspend fun refreshDashboard() {
        val base = buildApiBaseUrl(serverHost)
        try {
            val (sCode, sBody) = apiRequest("$base/slots")
            if (sCode in 200..299) {
                val (sum, list) = parseSlots(sBody)
                summary = sum
                slots = list
                slotsRawJson = JSONObject(sBody).optJSONArray("slots")?.toString() ?: "[]"
                isOnline = true
                connectionError = ""
            } else {
                isOnline = false
                connectionError = "HTTP $sCode from $base"
            }

            val (aCode, aBody) = apiRequest("$base/alerts/latest")
            if (aCode in 200..299) {
                val (latest, allAlerts) = parseAlerts(aBody)
                activeAlert = latest
                alerts = allAlerts
                if (latest != null && latest.id != lastBeepedAlertId) {
                    lastBeepedAlertId = latest.id
                    try {
                        ToneGenerator(AudioManager.STREAM_ALARM, 90)
                            .startTone(ToneGenerator.TONE_CDMA_ALERT_CALL_GUARD, 600)
                    } catch (_: Exception) { }
                }
            }
        } catch (e: Exception) {
            isOnline = false
            connectionError = e.localizedMessage ?: "Cannot reach $base"
        }
    }

    suspend fun refreshBicyclesAndLogs() {
        val base = buildApiBaseUrl(serverHost)
        try {
            val (bCode, bBody) = apiRequest("$base/bicycles")
            if (bCode in 200..299) bicycles = parseBicycles(bBody)
            val (lCode, lBody) = apiRequest("$base/logs")
            if (lCode in 200..299) logs = parseLogs(lBody)
        } catch (_: Exception) { }
    }

    suspend fun pollTapScan() {
        val base = buildApiBaseUrl(serverHost)
        try {
            val (code, body) = apiRequest("$base/telemetry/last-scan")
            if (code in 200..299) {
                val scan = JSONObject(body).optJSONObject("scan") ?: return
                val scannedAt = scan.safeStr("scanned_at")
                if (scannedAt.isNotEmpty() && scannedAt != lastSeenScanTime) {
                    lastSeenScanTime = scannedAt
                    val uid = scan.safeStr("rfid_uid")
                    regRfid = uid
                    val already = scan.optBoolean("already_registered", false)
                    detectedUidStatus = if (already) {
                        "Scanned $uid (already registered)"
                    } else {
                        "Card detected: $uid — ready to register!"
                    }
                }
            }
        } catch (_: Exception) { }
    }

    LaunchedEffect(serverHost, selectedTab) {
        refreshDashboard()
        refreshBicyclesAndLogs()
        while (true) {
            delay(2000)
            refreshDashboard()
            if (selectedTab == 1) pollTapScan()
            if (selectedTab == 2 && user.isPrivileged) refreshBicyclesAndLogs()
        }
    }

    Scaffold(
        containerColor = BgPage,
        topBar = {
            Surface(color = BrandNavy, shadowElevation = 4.dp) {
                Column(modifier = Modifier.fillMaxWidth().statusBarsPadding()) {
                    Box(modifier = Modifier.fillMaxWidth().height(3.dp).background(BrandOrange))
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 12.dp, vertical = 10.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                            CampusCycleLogoBadge()
                            Spacer(Modifier.width(10.dp))
                            Column {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text("CAMPUS", color = Color.White, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                                    Text("CYCLE", color = Color(0xFFF07A2E), fontWeight = FontWeight.ExtraBold, fontSize = 15.sp)
                                    Spacer(Modifier.width(6.dp))
                                    Surface(
                                        color = if (user.isPrivileged) BrandOrange else StatusVacant,
                                        shape = RoundedCornerShape(5.dp)
                                    ) {
                                        Text(
                                            text = user.role.label.uppercase(),
                                            color = Color.White,
                                            fontSize = 9.sp,
                                            fontWeight = FontWeight.Bold,
                                            modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp)
                                        )
                                    }
                                }
                                Spacer(Modifier.height(2.dp))
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Box(
                                        modifier = Modifier
                                            .size(7.dp)
                                            .clip(CircleShape)
                                            .background(if (isOnline) StatusVacant else StatusAlert)
                                    )
                                    Spacer(Modifier.width(5.dp))
                                    Text(
                                        text = if (isOnline) "Live (2s) • ${user.schoolId}" else "Offline • Tap ⚙",
                                        color = Color(0xFFCBD5E1),
                                        fontSize = 11.sp
                                    )
                                }
                            }
                        }

                        Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                            Surface(
                                onClick = { showServerDialog = true },
                                color = BrandNavyDark,
                                shape = RoundedCornerShape(8.dp),
                                border = BorderStroke(1.dp, Color(0xFF2B4B7C))
                            ) {
                                Text(
                                    "⚙",
                                    color = Color(0xFFFFB27E),
                                    fontSize = 14.sp,
                                    modifier = Modifier.padding(horizontal = 9.dp, vertical = 6.dp)
                                )
                            }
                            Surface(
                                onClick = onLogout,
                                color = BrandNavyDark,
                                shape = RoundedCornerShape(8.dp),
                                border = BorderStroke(1.dp, Color(0xFF2B4B7C))
                            ) {
                                Text(
                                    "Logout",
                                    color = Color.White,
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    modifier = Modifier.padding(horizontal = 9.dp, vertical = 7.dp)
                                )
                            }
                        }
                    }
                }
            }
        },
        bottomBar = {
            NavigationBar(containerColor = Color.White) {
                val navColors = NavigationBarItemDefaults.colors(
                    selectedIconColor = BrandOrange,
                    selectedTextColor = BrandNavy,
                    indicatorColor = BrandOrange.copy(alpha = 0.14f)
                )
                NavigationBarItem(
                    selected = selectedTab == 0,
                    onClick = { selectedTab = 0 },
                    icon = { Text("●", fontSize = 16.sp) },
                    label = { Text("Campus Map", fontWeight = FontWeight.SemiBold) },
                    colors = navColors
                )
                NavigationBarItem(
                    selected = selectedTab == 1,
                    onClick = {
                        selectedTab = 1
                        scope.launch { refreshBicyclesAndLogs() }
                    },
                    icon = { Text("+", fontSize = 18.sp, fontWeight = FontWeight.Bold) },
                    label = { Text(if (user.isPrivileged) "Registry" else "My Bike", fontWeight = FontWeight.SemiBold) },
                    colors = navColors
                )
                if (user.isPrivileged) {
                    NavigationBarItem(
                        selected = selectedTab == 2,
                        onClick = {
                            selectedTab = 2
                            scope.launch { refreshBicyclesAndLogs() }
                        },
                        icon = { Text("≡", fontSize = 18.sp, fontWeight = FontWeight.Bold) },
                        label = { Text("Logs & Alerts", fontWeight = FontWeight.SemiBold) },
                        colors = navColors
                    )
                }
            }
        }
    ) { innerPadding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(innerPadding)
                .padding(horizontal = 14.dp, vertical = 10.dp)
        ) {
            if (!isOnline && connectionError.isNotEmpty()) {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color(0xFFFFF7ED)),
                    border = BorderStroke(1.dp, BrandOrange.copy(alpha = 0.5f)),
                    modifier = Modifier.fillMaxWidth().padding(bottom = 10.dp)
                ) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Text(
                            "Cannot reach backend ($serverHost:8000)",
                            color = Color(0xFF9A3412),
                            fontWeight = FontWeight.Bold,
                            fontSize = 13.sp
                        )
                        Text(
                            "Tap ⚙ above to check IP. ($connectionError)",
                            color = Color(0xFF7C2D12),
                            fontSize = 11.sp
                        )
                    }
                }
            }

            // Theft Alert Banner
            activeAlert?.let { alert ->
                Card(
                    colors = CardDefaults.cardColors(containerColor = StatusAlert),
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier.fillMaxWidth().padding(bottom = 12.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp)) {
                        Text(
                            text = "⚠ SECURITY ALERT: Unauthorized Removal!",
                            color = Color.White,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 14.sp
                        )
                        Spacer(Modifier.height(4.dp))
                        Text(
                            text = "${alert.slotCode} • ${alert.riderInfo}",
                            color = Color(0xFFFEE2E2),
                            fontSize = 12.sp
                        )
                        if (user.isPrivileged) {
                            Spacer(Modifier.height(10.dp))
                            Button(
                                onClick = {
                                    scope.launch {
                                        val base = buildApiBaseUrl(serverHost)
                                        val (code, _) = apiRequest("$base/alerts/${alert.id}/resolve", "POST")
                                        if (code in 200..299) {
                                            Toast.makeText(context, "Alert resolved!", Toast.LENGTH_SHORT).show()
                                            refreshDashboard()
                                            refreshBicyclesAndLogs()
                                        }
                                    }
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = Color.White, contentColor = StatusAlert),
                                shape = RoundedCornerShape(10.dp),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Text("✓ Resolve Alert & Reset Rack", fontWeight = FontWeight.Bold)
                            }
                        } else {
                            Spacer(Modifier.height(4.dp))
                            Text(
                                text = "Campus Security has been notified.",
                                color = Color.White,
                                fontWeight = FontWeight.SemiBold,
                                fontSize = 11.sp
                            )
                        }
                    }
                }
            }

            when (selectedTab) {
                0 -> LiveMonitorScreen(summary, slots, slotsRawJson)
                1 -> RegistryScreen(
                    user = user,
                    regRfid = regRfid,
                    onRfidChange = { regRfid = it },
                    detectedUidStatus = detectedUidStatus,
                    bicycles = bicycles,
                    onRegister = { schoolId, name, email, uid, model, color ->
                        val base = buildApiBaseUrl(serverHost)
                        val body = JSONObject().apply {
                            put("school_id", schoolId)
                            put("name", name)
                            put("email", email)
                            put("rfid_uid", uid.uppercase())
                            put("bike_model", model)
                            put("color", color)
                        }
                        val (code, resp) = apiRequest("$base/registry", "POST", body)
                        if (code in 200..299) {
                            refreshBicyclesAndLogs()
                            true to (JSONObject(resp).optString("message").ifEmpty { "Registered successfully!" })
                        } else {
                            val errMsg = try {
                                val j = JSONObject(resp)
                                j.optString("message").ifEmpty { "HTTP $code validation error" }
                            } catch (_: Exception) {
                                "HTTP $code error"
                            }
                            false to "HTTP $code: $errMsg"
                        }
                    },
                    onDeleteBike = { id ->
                        scope.launch {
                            val base = buildApiBaseUrl(serverHost)
                            val (code, _) = apiRequest("$base/bicycles/$id", "DELETE")
                            if (code in 200..299) {
                                Toast.makeText(context, "Bicycle removed", Toast.LENGTH_SHORT).show()
                                refreshBicyclesAndLogs()
                            }
                        }
                    }
                )
                2 -> LogsAndAlertsScreen(
                    logs = logs,
                    alerts = alerts,
                    onResolveAlert = { id ->
                        scope.launch {
                            val base = buildApiBaseUrl(serverHost)
                            val (code, _) = apiRequest("$base/alerts/$id/resolve", "POST")
                            if (code in 200..299) {
                                refreshDashboard()
                                refreshBicyclesAndLogs()
                            }
                        }
                    }
                )
            }
        }
    }

    if (showServerDialog) {
        ServerIpDialog(
            currentHost = serverHost,
            onDismiss = { showServerDialog = false },
            onSave = {
                onSaveHost(it)
                showServerDialog = false
                scope.launch {
                    refreshDashboard()
                    refreshBicyclesAndLogs()
                }
            }
        )
    }
}

@Composable
private fun ServerIpDialog(
    currentHost: String,
    onDismiss: () -> Unit,
    onSave: (String) -> Unit
) {
    var ipInput by remember { mutableStateOf(currentHost) }
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Backend Server IP", color = BrandNavy, fontWeight = FontWeight.Bold) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text(
                    "Enter laptop IPv4 on current Wi-Fi (or 127.0.0.1 over USB). Port 8000 is added automatically.",
                    fontSize = 12.sp,
                    color = Color(0xFF475569)
                )
                OutlinedTextField(
                    value = ipInput,
                    onValueChange = { ipInput = it },
                    label = { Text("Server IP") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )
            }
        },
        confirmButton = {
            Button(
                onClick = { onSave(ipInput.trim()) },
                colors = ButtonDefaults.buttonColors(containerColor = BrandOrange)
            ) { Text("Save & Connect") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Cancel") }
        }
    )
}

@SuppressLint("SetJavaScriptEnabled", "ClickableViewAccessibility")
@Composable
private fun MsuIitLeafletMap(slotsRawJson: String, modifier: Modifier = Modifier) {
    val mapHtml = remember {
        """
        <!DOCTYPE html>
        <html>
        <head>
            <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
            <meta name="referrer" content="strict-origin-when-cross-origin" />
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" />
            <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
            <style>
                html, body { margin: 0; padding: 0; width: 100%; height: 100%; background: #E2E8F0; }
                #map { width: 100%; height: 100vh; min-height: 235px; }
                .err { padding: 16px; font-family: sans-serif; font-size: 12px; color: #334155; }
            </style>
        </head>
        <body>
            <div id="map"></div>
            <script>
                if (typeof L === 'undefined') {
                    document.getElementById('map').innerHTML = '<div class="err">Map library could not load. Check phone internet connection.</div>';
                } else {
                    const COORDS = {
                        'RACK-A1': { c: [8.24140, 124.24470], label: 'CCS / ICT Building Rack A' },
                        'RACK-A2': { c: [8.24158, 124.24392], label: 'COE Bike Parking Rack' },
                        'RACK-B1': { c: [8.24078, 124.24324], label: 'CEBA / CASS Walkway Rack' }
                    };
                    const osmDe = L.tileLayer('https://tile.openstreetmap.de/{z}/{x}/{y}.png', {
                        maxZoom: 20, maxNativeZoom: 19, attribution: '&copy; OSM'
                    });
                    const voyager = L.tileLayer('https://a.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png', {
                        maxZoom: 20, maxNativeZoom: 19, attribution: '&copy; CARTO'
                    });
                    const esri = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                        maxZoom: 20, maxNativeZoom: 18, attribution: '&copy; Esri'
                    });

                    const map = L.map('map', { center: [8.24115, 124.24395], zoom: 17, layers: [osmDe] });
                    L.control.layers({ 'OSM': osmDe, 'Voyager': voyager, 'Esri': esri }).addTo(map);

                    // Auto-fallback to Voyager if OSM DE blocks or fails
                    let errCount = 0;
                    osmDe.on('tileerror', () => {
                        errCount++;
                        if (errCount >= 2 && map.hasLayer(osmDe)) {
                            map.removeLayer(osmDe);
                            voyager.addTo(map);
                        }
                    });

                    const markers = {};
                    window.updateSlots = function(slots) {
                        if (!Array.isArray(slots)) return;
                        slots.forEach(s => {
                            const info = COORDS[s.slot_code];
                            const coords = info ? info.c : [8.24115, 124.24395];
                            const label = info ? info.label : s.rack_name;
                            const color = s.status === 'occupied' ? '#DD631B' : (s.status === 'alert' ? '#DC2626' : '#10B981');
                            const owner = s.active_log && s.active_log.bicycle && s.active_log.bicycle.user
                                ? '<br>Rider: ' + s.active_log.bicycle.user.name
                                : '';
                            const popup = '<b>' + s.slot_code + '</b><br>' + label + '<br>Status: <b>' + s.status.toUpperCase() + '</b>' + owner;
                            if (!markers[s.slot_code]) {
                                markers[s.slot_code] = L.circleMarker(coords, {
                                    radius: 11, color: '#ffffff', weight: 2.5, fillColor: color, fillOpacity: 0.92
                                }).addTo(map).bindPopup(popup);
                            } else {
                                markers[s.slot_code].setStyle({ fillColor: color }).setPopupContent(popup);
                            }
                        });
                    };
                    setTimeout(() => map.invalidateSize(), 200);
                }
            </script>
        </body>
        </html>
        """.trimIndent()
    }

    Card(
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, Color(0xFFE2E8F0)),
        shape = RoundedCornerShape(14.dp),
        modifier = modifier.fillMaxWidth()
    ) {
        Column(modifier = Modifier.padding(10.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth().padding(bottom = 6.dp),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text("MSU-IIT Live Campus Map", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = BrandNavy)
                Text("● Vacant  ● Occupied  ● Alert", fontSize = 10.sp, color = Color(0xFF64748B))
            }
            AndroidView(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(235.dp)
                    .clip(RoundedCornerShape(10.dp)),
                factory = { ctx ->
                    WebView(ctx).apply {
                        layoutParams = ViewGroup.LayoutParams(
                            ViewGroup.LayoutParams.MATCH_PARENT,
                            ViewGroup.LayoutParams.MATCH_PARENT
                        )
                        settings.javaScriptEnabled = true
                        settings.domStorageEnabled = true
                        settings.loadWithOverviewMode = true
                        settings.useWideViewPort = true
                        settings.mixedContentMode = WebSettings.MIXED_CONTENT_ALWAYS_ALLOW
                        webChromeClient = WebChromeClient()
                        webViewClient = object : WebViewClient() {
                            override fun onPageFinished(view: WebView?, url: String?) {
                                view?.evaluateJavascript("if(window.updateSlots) window.updateSlots($slotsRawJson);", null)
                            }
                        }
                        setOnTouchListener { v, event ->
                            if (event.action == MotionEvent.ACTION_DOWN || event.action == MotionEvent.ACTION_MOVE) {
                                v.parent?.requestDisallowInterceptTouchEvent(true)
                            }
                            false
                        }
                        loadDataWithBaseURL("https://localhost/", mapHtml, "text/html", "UTF-8", null)
                    }
                },
                update = { webView ->
                    webView.evaluateJavascript("if(window.updateSlots) window.updateSlots($slotsRawJson);", null)
                }
            )
        }
    }
}

@Composable
private fun LiveMonitorScreen(summary: SlotSummary, slots: List<RackSlot>, slotsRawJson: String) {
    LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        item {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                KpiCard("TOTAL SLOTS", summary.total.toString(), BrandNavy, Modifier.weight(1f))
                KpiCard("VACANT", summary.vacant.toString(), StatusVacant, Modifier.weight(1f))
            }
            Spacer(Modifier.height(10.dp))
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                KpiCard("OCCUPIED (ARMED)", summary.occupied.toString(), BrandOrange, Modifier.weight(1f))
                KpiCard("ACTIVE ALERTS", summary.alert.toString(), StatusAlert, Modifier.weight(1f))
            }
        }

        item {
            MsuIitLeafletMap(slotsRawJson = slotsRawJson)
        }

        item {
            Text(
                text = "Rack Slot Status",
                fontWeight = FontWeight.Bold,
                fontSize = 15.sp,
                color = BrandNavy,
                modifier = Modifier.padding(top = 2.dp)
            )
        }

        items(slots, key = { it.id }) { slot ->
            val accent = when (slot.status) {
                "occupied" -> BrandOrange
                "alert" -> StatusAlert
                else -> StatusVacant
            }
            val statusLabel = when (slot.status) {
                "occupied" -> "OCCUPIED (ARMED)"
                "alert" -> "ALERT"
                else -> "VACANT"
            }

            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.5.dp, accent.copy(alpha = 0.45f)),
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(14.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    text = slot.slotCode,
                                    fontWeight = FontWeight.ExtraBold,
                                    fontFamily = FontFamily.Monospace,
                                    fontSize = 15.sp,
                                    color = BrandNavy
                                )
                                if (slot.slotCode == "RACK-A1") {
                                    Spacer(Modifier.width(6.dp))
                                    Surface(color = BrandNavy, shape = RoundedCornerShape(4.dp)) {
                                        Text(
                                            "ESP32 LIVE",
                                            color = Color(0xFFFFB27E),
                                            fontSize = 9.sp,
                                            fontWeight = FontWeight.Bold,
                                            modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp)
                                        )
                                    }
                                }
                            }
                            Text(slot.rackName, fontSize = 12.sp, color = Color(0xFF64748B))
                        }

                        Surface(color = accent.copy(alpha = 0.14f), shape = RoundedCornerShape(999.dp)) {
                            Text(
                                text = statusLabel,
                                color = accent,
                                fontSize = 10.sp,
                                fontWeight = FontWeight.Bold,
                                modifier = Modifier.padding(horizontal = 9.dp, vertical = 4.dp)
                            )
                        }
                    }

                    Spacer(Modifier.height(8.dp))
                    Box(modifier = Modifier.fillMaxWidth().height(1.dp).background(Color(0xFFE2E8F0)))
                    Spacer(Modifier.height(8.dp))

                    if (slot.riderName.isNotEmpty()) {
                        Text(
                            text = "Rider: ${slot.riderName} (${slot.riderSchoolId})",
                            fontSize = 13.sp,
                            fontWeight = FontWeight.SemiBold,
                            color = BrandNavy
                        )
                        Text(
                            text = "RFID: ${slot.rfidUid} • ${slot.bikeModel}",
                            fontSize = 12.sp,
                            color = Color(0xFF475569),
                            fontFamily = FontFamily.Monospace
                        )
                    } else {
                        Text("No bicycle currently parked.", fontSize = 12.sp, color = Color(0xFF94A3B8))
                    }
                }
            }
        }
    }
}

@Composable
private fun KpiCard(title: String, value: String, color: Color, modifier: Modifier = Modifier) {
    Card(
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, Color(0xFFE2E8F0)),
        shape = RoundedCornerShape(14.dp),
        modifier = modifier
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Text(title, fontSize = 10.sp, fontWeight = FontWeight.Bold, color = color)
            Spacer(Modifier.height(4.dp))
            Text(value, fontSize = 26.sp, fontWeight = FontWeight.ExtraBold, color = color)
        }
    }
}

@Composable
private fun RegistryScreen(
    user: LoggedInUser,
    regRfid: String,
    onRfidChange: (String) -> Unit,
    detectedUidStatus: String,
    bicycles: List<BicycleItem>,
    onRegister: suspend (String, String, String, String, String, String) -> Pair<Boolean, String>,
    onDeleteBike: (Int) -> Unit
) {
    val scope = rememberCoroutineScope()
    var schoolId by remember { mutableStateOf(if (user.role == UserRole.CYCLIST) user.schoolId else "") }
    var name by remember { mutableStateOf(if (user.role == UserRole.CYCLIST) user.name else "") }
    var email by remember { mutableStateOf("") }
    var model by remember { mutableStateOf("") }
    var color by remember { mutableStateOf("") }
    var feedback by remember { mutableStateOf<Pair<Boolean, String>?>(null) }

    val visibleBikes = if (user.isPrivileged) bicycles else bicycles.filter { it.schoolId.equals(user.schoolId, true) }

    LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                shape = RoundedCornerShape(14.dp),
                border = BorderStroke(1.dp, Color(0xFFE2E8F0)),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text(
                        if (user.isPrivileged) "Digital Registry Onboarding" else "Register My Bicycle",
                        fontWeight = FontWeight.Bold,
                        fontSize = 16.sp,
                        color = BrandNavy
                    )
                    Surface(
                        color = BrandNavy.copy(alpha = 0.06f),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(10.dp)) {
                            Text("ESP32 Tap-to-Register", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = BrandNavy)
                            Text(detectedUidStatus, fontSize = 11.sp, color = BrandOrange)
                        }
                    }

                    feedback?.let { (ok, msg) ->
                        Surface(
                            color = if (ok) Color(0xFFECFDF5) else Color(0xFFFEF2F2),
                            shape = RoundedCornerShape(10.dp),
                            border = BorderStroke(1.dp, if (ok) StatusVacant else StatusAlert),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Text(
                                text = msg,
                                color = if (ok) Color(0xFF065F46) else Color(0xFF991B1B),
                                fontSize = 12.sp,
                                modifier = Modifier.padding(10.dp)
                            )
                        }
                    }

                    OutlinedTextField(value = schoolId, onValueChange = { schoolId = it }, label = { Text("MSU-IIT School ID") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("Full Name") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = email, onValueChange = { email = it }, label = { Text("MSU-IIT Email") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = regRfid, onValueChange = onRfidChange, label = { Text("RFID Tag UID (Auto-fills on tap)") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        OutlinedTextField(value = model, onValueChange = { model = it }, label = { Text("Bike Model") }, singleLine = true, modifier = Modifier.weight(1f))
                        OutlinedTextField(value = color, onValueChange = { color = it }, label = { Text("Color") }, singleLine = true, modifier = Modifier.weight(1f))
                    }

                    Button(
                        onClick = {
                            scope.launch {
                                val res = onRegister(schoolId.trim(), name.trim(), email.trim(), regRfid.trim(), model.trim(), color.trim())
                                feedback = res
                                if (res.first) {
                                    email = ""; onRfidChange(""); model = ""; color = ""
                                }
                            }
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = BrandNavy),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Register Cyclist & Bicycle", fontWeight = FontWeight.Bold)
                    }
                }
            }
        }

        item {
            Text(
                if (user.isPrivileged) "All Registered Bicycles (${visibleBikes.size})" else "My Registered Bicycles (${visibleBikes.size})",
                fontWeight = FontWeight.Bold,
                fontSize = 15.sp,
                color = BrandNavy,
                modifier = Modifier.padding(top = 4.dp)
            )
        }

        items(visibleBikes, key = { it.id }) { bike ->
            Card(
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, Color(0xFFE2E8F0)),
                shape = RoundedCornerShape(12.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Row(
                    modifier = Modifier.padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text("${bike.ownerName} (${bike.schoolId})", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = BrandNavy)
                        Text("${bike.bikeModel} (${bike.color})", fontSize = 12.sp, color = Color(0xFF475569))
                        Text("UID: ${bike.rfidUid}", fontSize = 12.sp, fontFamily = FontFamily.Monospace, color = BrandOrange)
                    }
                    if (user.isPrivileged) {
                        OutlinedButton(
                            onClick = { onDeleteBike(bike.id) },
                            border = BorderStroke(1.dp, StatusAlert.copy(alpha = 0.5f))
                        ) {
                            Text("Delete", color = StatusAlert, fontSize = 11.sp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun LogsAndAlertsScreen(
    logs: List<ParkingLogItem>,
    alerts: List<SecurityAlertItem>,
    onResolveAlert: (Int) -> Unit
) {
    LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        item {
            Text("Recent Parking Logs (${logs.size})", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = BrandNavy)
        }
        if (logs.isEmpty()) {
            item { Text("No parking logs yet.", fontSize = 12.sp, color = Color(0xFF94A3B8)) }
        } else {
            items(logs.take(15), key = { "log-${it.id}" }) { log ->
                val isParked = log.timeOut.isEmpty()
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, Color(0xFFE2E8F0)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("${log.slotCode} • ${log.cyclist}", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = BrandNavy)
                            Text(
                                text = if (isParked) "PARKED" else "CHECKED OUT",
                                fontSize = 10.sp,
                                fontWeight = FontWeight.Bold,
                                color = if (isParked) BrandOrange else Color(0xFF64748B)
                            )
                        }
                        Text("UID: ${log.rfidUid}", fontSize = 11.sp, fontFamily = FontFamily.Monospace, color = Color(0xFF475569))
                        Text("In: ${shortTime(log.timeIn)}   Out: ${shortTime(log.timeOut)}", fontSize = 11.sp, color = Color(0xFF64748B))
                    }
                }
            }
        }

        item {
            Spacer(Modifier.height(6.dp))
            Text("Security Alert Logs (${alerts.size})", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = BrandNavy)
        }
        if (alerts.isEmpty()) {
            item { Text("No security alerts recorded.", fontSize = 12.sp, color = Color(0xFF94A3B8)) }
        } else {
            items(alerts.take(15), key = { "alert-${it.id}" }) { a ->
                val active = a.resolvedAt.isEmpty()
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, if (active) StatusAlert else Color(0xFFE2E8F0)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier.padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("${a.slotCode} • ${a.alertType}", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = if (active) StatusAlert else BrandNavy)
                            Text(a.riderInfo, fontSize = 11.sp, color = Color(0xFF475569))
                            Text(shortTime(a.createdAt), fontSize = 11.sp, color = Color(0xFF64748B))
                        }
                        if (active) {
                            Button(
                                onClick = { onResolveAlert(a.id) },
                                colors = ButtonDefaults.buttonColors(containerColor = StatusAlert)
                            ) {
                                Text("Resolve", fontSize = 11.sp)
                            }
                        } else {
                            Text("Resolved", fontSize = 11.sp, color = Color(0xFF64748B))
                        }
                    }
                }
            }
        }
    }
}