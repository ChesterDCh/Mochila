package cu.cubava.mochila

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.media.AudioAttributes
import android.media.MediaPlayer
import android.net.Uri
import android.os.BatteryManager
import android.os.Bundle
import android.os.PowerManager
import android.widget.VideoView
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.detectHorizontalDragGestures
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import kotlinx.coroutines.delay

private const val RADIO_STREAM = "https://icecast.teveo.cu/b3jbfThq"
private const val SAMPLE_VIDEO = "https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4"
private const val SAMPLE_AUDIO = "https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3"

enum class Screen(val label: String, val icon: ImageVector) {
    Launcher("Inicio", Icons.Filled.Home),
    Radio("Radio", Icons.Filled.Radio),
    Tv("Televisión", Icons.Filled.LiveTv),
    Music("Música", Icons.Filled.LibraryMusic),
    Video("Películas y Series", Icons.Filled.Movie),
    Docs("Documentos", Icons.Filled.MenuBook),
    Offline("Mochila Offline", Icons.Filled.Folder),
    Basket("Mis descargas", Icons.Filled.ShoppingBasket),
}
enum class ThemeMode(val label: String) { AUTO("Automático (batería/ahorro)"), LIGHT("Claro"), DARK("Oscuro") }

data class Station(val id: String, val name: String, val desc: String, val stream: String)
val stations = listOf(
    Station("reloj", "Radio Reloj", "Radio Reloj en Vivo · La Habana, Cuba", RADIO_STREAM),
    Station("jwTRp2MBqqrdsWy7", "Radio Artemisa", "Desde Artemisa.", "https://icecast.teveo.cu/jwTRp2MBqqrdsWy7"),
    Station("8zejrxvKXezkSnnK", "Radio 26", "Matanzas.", "https://icecast.teveo.cu/8zejrxvKXezkSnnK"),
    Station("g4bpuTEZNfR3VX7M", "Radio COCO", "El Periódico del Aire.", "https://icecast.teveo.cu/g4bpuTEZNfR3VX7M"),
    Station("BRrUwEVzQJ5gKDvb", "Radio CMHW", "La Reina Radial del Centro.", "https://icecast.teveo.cu/BRrUwEVzQJ5gKDvb"),
    Station("DVsB4YMCm5mQ9Db3", "Radio Enciclopedia", "Emisora cultural.", "https://icecast.teveo.cu/DVsB4YMCm5mQ9Db3"),
)

data class TvChannel(val name: String, val desc: String, val url: String)
val tvChannels = listOf(
    TvChannel("Canal Caribe", "Canal informativo de la TV Cubana.", "https://teveo.cu/live/video/d8wmFxA7rPfyctms"),
    TvChannel("Cubavisión", "Canal matriz de la Televisión Cubana.", "https://teveo.cu/live/video/G9bkUAyaJDwyJh5S"),
    TvChannel("Cubavisión Internacional", "Transmite vía satélite desde La Habana.", "https://teveo.cu/live/video/AKDdWvMTYzfsfnNJ"),
    TvChannel("Multivisión", "Canal Multivisión.", "https://teveo.cu/live/video/ubXyE5z29hgjJHSH"),
    TvChannel("Tele Rebelde", "Canal de los deportes en Cuba.", "https://teveo.cu/live/video/zeZmyVqvdkR4GWRu"),
)

data class FsNode(val name: String, val isDir: Boolean, val children: MutableList<FsNode> = mutableListOf(), val size: String = "")
fun defaultOfflineTree() = mutableListOf(
    FsNode("Aplicaciones", true, mutableListOf(FsNode("Reproductor Mochila 2.1.apk", false, size="12 MB"), FsNode("Lodox Retro Arcade.apk", false, size="48 MB"))),
    FsNode("De mi terruño", true, mutableListOf(FsNode("Voces del Campo - Parranda y Son", true, mutableListOf(FsNode("01 - La Cuajada.mp3", false, size="7.8 MB"), FsNode("02 - Parranda Vieja.mp3", false, size="8.1 MB"))))),
    FsNode("Educación para Todos", true, mutableListOf(FsNode("Matemática Secundaria - Lección 1.mp4", false, size="184 MB"), FsNode("Programación Básica.pdf", false, size="4.3 MB"))),
    FsNode("Estanquillo", true, mutableListOf(FsNode("Libros", true, mutableListOf(FsNode("Juan Carlos Díaz - El Flamboyán Rojo.pdf", false, size="3.8 MB"))), FsNode("Audiolibros", true, mutableListOf(FsNode("Orígenes.m4b", false, size="42 MB"))))),
    FsNode("Ludox", true, mutableListOf(FsNode("Lodox Kart.apk", false, size="52 MB"))),
    FsNode("Me Dicen Cuba", true, mutableListOf(FsNode("Novelas Finalizadas", true, mutableListOf(FsNode("La Rosa de Pantaleón EP01.mp4", false, size="210 MB"))))),
    FsNode("Somos el Mundo", true),
    FsNode("Utilisimo", true, mutableListOf(FsNode("Herramientas Mochila.zip", false, size="24.8 MB"))),
)
val ROOT_IMMUTABLE = setOf("Aplicaciones","De mi terruño","Educación para Todos","Estanquillo","Ludox","Me Dicen Cuba","Somos el Mundo","Utilisimo")

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent { MochilaApp() }
    }
}

@Composable
fun rememberAutoDark(): Boolean {
    val context = LocalContext.current
    var saver by remember { mutableStateOf(isPowerSaver(context)) }
    var lowBattery by remember { mutableStateOf(isLowBattery(context)) }
    DisposableEffect(context) {
        val receiver = object : BroadcastReceiver() {
            override fun onReceive(ctx: Context?, intent: Intent?) { saver = isPowerSaver(context); lowBattery = isLowBattery(context) }
        }
        val filter = IntentFilter().apply {
            addAction(PowerManager.ACTION_POWER_SAVE_MODE_CHANGED)
            addAction(Intent.ACTION_BATTERY_CHANGED)
            addAction(Intent.ACTION_BATTERY_LOW)
            addAction(Intent.ACTION_BATTERY_OKAY)
        }
        context.registerReceiver(receiver, filter)
        onDispose { context.unregisterReceiver(receiver) }
    }
    return saver || lowBattery
}
private fun isPowerSaver(context: Context): Boolean = (context.getSystemService(Context.POWER_SERVICE) as PowerManager).isPowerSaveMode
private fun isLowBattery(context: Context): Boolean {
    val intent = context.registerReceiver(null, IntentFilter(Intent.ACTION_BATTERY_CHANGED)) ?: return false
    val level = intent.getIntExtra(BatteryManager.EXTRA_LEVEL, -1)
    val scale = intent.getIntExtra(BatteryManager.EXTRA_SCALE, -1)
    val pct = if (level >= 0 && scale > 0) level * 100 / scale else 100
    return pct <= 20
}

@Composable
fun MochilaTheme(mode: ThemeMode, content: @Composable () -> Unit) {
    val autoDark = rememberAutoDark()
    val dark = when (mode) { ThemeMode.AUTO -> autoDark; ThemeMode.DARK -> true; ThemeMode.LIGHT -> false }
    val scheme = if (dark) darkColorScheme(primary = Color(0xFFA78BFA), secondary = Color(0xFF22D3EE), background = Color(0xFF0F0F14), surface = Color(0xFF18181F), onSurface = Color(0xFFF3F4F6))
    else lightColorScheme(primary = Color(0xFF7C3AED), secondary = Color(0xFF0891B2), background = Color(0xFFF8F7FC), surface = Color(0xFFFFFFFF), onSurface = Color(0xFF1F1F28))
    MaterialTheme(colorScheme = scheme, content = content)
}
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MochilaApp() {
    var themeMode by remember { mutableStateOf(ThemeMode.AUTO) }
    var screen by remember { mutableStateOf(Screen.Launcher) }
    var showSplash by remember { mutableStateOf(true) }
    val leftDrawer = rememberDrawerState(DrawerValue.Closed)
    val rightDrawer = rememberDrawerState(DrawerValue.Closed)
    val scope = rememberCoroutineScope()
    var showProfile by remember { mutableStateOf(false) }
    val autoDark = rememberAutoDark()
    val offlineTree = remember { mutableStateListOf<FsNode>().apply { addAll(defaultOfflineTree()) } }

    LaunchedEffect(Unit) { delay(1400); showSplash = false }

    MochilaTheme(themeMode) {
        if (showSplash) {
            SplashScreen()
        } else {
            // Cajón derecho: Panel de control (desliza de derecha a izquierda)
            ModalNavigationDrawer(
                drawerState = rightDrawer,
                drawerContent = {
                    ModalDrawerSheet(modifier = Modifier.width(320.dp)) {
                        Spacer(Modifier.height(12.dp))
                        Text("Panel de control", modifier = Modifier.padding(20.dp), fontWeight = FontWeight.Black, fontSize = 20.sp)
                        NavigationDrawerItem(label = { Text("Mi cuenta / Perfil") }, selected = false, onClick = { showProfile = true; scope.launch { rightDrawer.close() } }, icon = { Icon(Icons.Filled.AccountCircle, null) }, modifier = Modifier.padding(NavigationDrawerItemDefaults.ItemPadding))
                        NavigationDrawerItem(label = { Text("Mis descargas") }, selected = screen == Screen.Basket, onClick = { screen = Screen.Basket; scope.launch { rightDrawer.close() } }, icon = { Icon(Icons.Filled.ShoppingBasket, null) }, modifier = Modifier.padding(NavigationDrawerItemDefaults.ItemPadding))
                        HorizontalDivider(Modifier.padding(vertical = 8.dp))
                        Text("Apariencia", modifier = Modifier.padding(horizontal = 20.dp, vertical = 6.dp), fontWeight = FontWeight.Bold)
                        ThemeMode.entries.forEach { m ->
                            NavigationDrawerItem(label = { Text(m.label) }, selected = themeMode == m, onClick = { themeMode = m }, icon = { Icon(Icons.Filled.SettingsBrightness, null) }, modifier = Modifier.padding(NavigationDrawerItemDefaults.ItemPadding))
                        }
                        Spacer(Modifier.height(8.dp))
                        val hint = when { themeMode != ThemeMode.AUTO -> "Modo ${themeMode.label.lowercase()} fijo."; autoDark -> "Automático: oscuro (ahorro/batería baja)."; else -> "Automático: claro (batería suficiente)." }
                        Text(hint, modifier = Modifier.padding(horizontal = 20.dp), fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f))
                    }
                }
            ) {
                // Cajón izquierdo: menú lateral (desliza de izquierda a derecha)
                ModalNavigationDrawer(
                    drawerState = leftDrawer,
                    drawerContent = {
                        ModalDrawerSheet {
                            Spacer(Modifier.height(14.dp))
                            Row(Modifier.padding(horizontal = 20.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                                Box(Modifier.size(42.dp).clip(CircleShape).background(MaterialTheme.colorScheme.primary), contentAlignment = Alignment.Center) { Text("M", color = Color.White, fontWeight = FontWeight.Black) }
                                Spacer(Modifier.width(12.dp))
                                Column { Text("Mochila", fontWeight = FontWeight.Black, fontSize = 20.sp); Text("…para la familia", color = MaterialTheme.colorScheme.primary, fontSize = 12.sp) }
                            }
                            HorizontalDivider(Modifier.padding(vertical = 8.dp))
                            Screen.entries.forEach { item ->
                                NavigationDrawerItem(label = { Text(item.label) }, selected = screen == item, onClick = { screen = item; scope.launch { leftDrawer.close() } }, icon = { Icon(item.icon, null) }, modifier = Modifier.padding(NavigationDrawerItemDefaults.ItemPadding))
                            }
                        }
                    }
                ) {
                    Scaffold(
                        topBar = {
                            TopAppBar(
                                title = { Text(screen.label, fontWeight = FontWeight.Bold) },
                                navigationIcon = { IconButton(onClick = { scope.launch { leftDrawer.open() } }) { Icon(Icons.Filled.Menu, contentDescription = "Menú") } },
                                actions = {
                                    IconButton(onClick = { scope.launch { rightDrawer.open() } }) { Icon(Icons.Filled.Tune, contentDescription = "Panel de control") }
                                    IconButton(onClick = { showProfile = true }) { Icon(Icons.Filled.AccountCircle, contentDescription = "Perfil", modifier = Modifier.size(30.dp)) }
                                }
                            )
                        }
                    ) { padding ->
                        Box(Modifier.padding(padding).fillMaxSize().background(MaterialTheme.colorScheme.background)
                            .pointerInput(Unit) {
                                var total = 0f
                                detectHorizontalDragGestures(onDragEnd = {
                                    when {
                                        total > 120f -> scope.launch { leftDrawer.open() }   // izquierda -> derecha
                                        total < -120f -> scope.launch { rightDrawer.open() } // derecha -> izquierda
                                    }
                                    total = 0f
                                }, onHorizontalDrag = { _, drag -> total += drag })
                            }
                        ) {
                            when (screen) {
                                Screen.Launcher -> LauncherScreen(onOpen = { screen = it })
                                Screen.Radio -> RadioScreen()
                                Screen.Tv -> TvScreen()
                                Screen.Music -> MusicPlayerScreen()
                                Screen.Video -> VideoPlayerScreen()
                                Screen.Docs -> DocsScreen()
                                Screen.Offline -> OfflineExplorerScreen(offlineTree)
                                Screen.Basket -> BasketScreen()
                            }
                        }
                    }
                }
            }
        }
        if (showProfile) ProfileSheet(onDismiss = { showProfile = false }, themeMode = themeMode, onMode = { themeMode = it })
    }
}

@Composable
fun SplashScreen() {
    Box(Modifier.fillMaxSize().background(Brush.verticalGradient(listOf(Color(0xFF1A102A), Color(0xFF7C3AED)))), contentAlignment = Alignment.Center) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Image(painter = painterResource(id = R.drawable.logo_mochila), contentDescription = "Mochila", modifier = Modifier.size(110.dp))
            Spacer(Modifier.height(18.dp))
            Text("Mochila", color = Color.White, fontSize = 34.sp, fontWeight = FontWeight.Black)
            Text("…para la familia", color = Color(0xFFFDE68A), fontSize = 16.sp, fontWeight = FontWeight.SemiBold)
        }
    }
}
@Composable
fun LauncherScreen(onOpen: (Screen) -> Unit) {
    val items = listOf(
        Triple("Radio", Icons.Filled.Radio, Screen.Radio),
        Triple("TV", Icons.Filled.LiveTv, Screen.Tv),
        Triple("Música", Icons.Filled.LibraryMusic, Screen.Music),
        Triple("Video", Icons.Filled.Movie, Screen.Video),
        Triple("Documentos", Icons.Filled.MenuBook, Screen.Docs),
        Triple("Mochila Offline", Icons.Filled.Folder, Screen.Offline),
        Triple("Mis descargas", Icons.Filled.ShoppingBasket, Screen.Basket),
    )
    Column(Modifier.fillMaxSize().padding(18.dp)) {
        Text("Mochila", fontSize = 28.sp, fontWeight = FontWeight.Black)
        Text("…para la familia", color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.SemiBold)
        Spacer(Modifier.height(20.dp))
        LazyVerticalGrid(columns = GridCells.Fixed(3), horizontalArrangement = Arrangement.spacedBy(14.dp), verticalArrangement = Arrangement.spacedBy(18.dp), modifier = Modifier.fillMaxSize()) {
            items(items) { (label, icon, screen) ->
                Column(horizontalAlignment = Alignment.CenterHorizontally, modifier = Modifier.clickable { onOpen(screen) }) {
                    Box(Modifier.size(72.dp).clip(RoundedCornerShape(20.dp)).background(Brush.linearGradient(listOf(MaterialTheme.colorScheme.primary, Color(0xFFDB2777)))), contentAlignment = Alignment.Center) {
                        Icon(icon, contentDescription = label, tint = Color.White, modifier = Modifier.size(34.dp))
                    }
                    Spacer(Modifier.height(8.dp))
                    Text(label, fontSize = 12.sp, textAlign = TextAlign.Center, lineHeight = 14.sp, maxLines = 2, overflow = TextOverflow.Ellipsis)
                }
            }
        }
    }
}

@Composable
fun RadioScreen() {
    val context = LocalContext.current
    var index by remember { mutableStateOf(0) }
    var playing by remember { mutableStateOf(false) }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    val favorites = remember { mutableStateListOf<String>() }
    val current = stations[index]
    val player = remember { MediaPlayer().apply { setAudioAttributes(AudioAttributes.Builder().setContentType(AudioAttributes.CONTENT_TYPE_MUSIC).setUsage(AudioAttributes.USAGE_MEDIA).build()) } }
    DisposableEffect(Unit) { onDispose { runCatching { player.release() } } }

    fun playStation(i: Int) {
        index = (i + stations.size) % stations.size
        loading = true; error = null
        runCatching { player.reset() }
        player.setOnPreparedListener { loading = false; it.start(); playing = true }
        player.setOnErrorListener { _, _, _ -> loading = false; playing = false; error = "No se pudo conectar."; true }
        try { player.setDataSource(context, Uri.parse(stations[index].stream)); player.prepareAsync() } catch (_: Exception) { loading = false; error = "Error al iniciar la emisora." }
    }
    fun toggle() { if (playing || loading) { runCatching { player.reset() }; playing = false; loading = false } else playStation(index) }
    fun toggleFav() { val id = current.id; if (favorites.contains(id)) favorites.remove(id) else favorites.add(id) }
    val ordered = remember(favorites.toList()) { stations.sortedWith(compareBy<Station> { if (favorites.contains(it.id)) 0 else 1 }.thenBy { it.name.lowercase() }) }

    LazyColumn(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        item {
            Card(shape = RoundedCornerShape(24.dp)) {
                Column(Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text(if (playing) "EN VIVO" else "RADIO", color = if (playing) Color(0xFFEF4444) else MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Bold)
                    Text(current.name, fontSize = 26.sp, fontWeight = FontWeight.Black, textAlign = TextAlign.Center)
                    Text(current.desc, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.75f), textAlign = TextAlign.Center)
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        Button(onClick = { playStation(index - 1) }) { Text("Anterior") }
                        Button(onClick = { toggle() }) { Text(if (loading) "..." else if (playing) "Pausar" else "Play") }
                        Button(onClick = { playStation(index + 1) }) { Text("Siguiente") }
                        Button(onClick = { toggleFav() }) { Icon(if (favorites.contains(current.id)) Icons.Filled.Favorite else Icons.Filled.FavoriteBorder, contentDescription = "Favorito") }
                    }
                    if (error != null) Text(error!!, color = MaterialTheme.colorScheme.error)
                }
            }
        }
        item { Text("Emisoras (favoritos primero)", fontWeight = FontWeight.Bold, fontSize = 18.sp) }
        itemsIndexed(ordered) { _, st ->
            val active = st.id == current.id
            Card(modifier = Modifier.fillMaxWidth().clickable { val i = stations.indexOfFirst { it.id == st.id }; if (i >= 0) playStation(i) }, colors = CardDefaults.cardColors(containerColor = if (active) MaterialTheme.colorScheme.primary.copy(alpha = 0.14f) else MaterialTheme.colorScheme.surface)) {
                Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                    Column(Modifier.weight(1f)) { Text(st.name, fontWeight = FontWeight.SemiBold); Text(st.desc, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f), maxLines = 1, overflow = TextOverflow.Ellipsis) }
                    IconButton(onClick = { if (favorites.contains(st.id)) favorites.remove(st.id) else favorites.add(st.id) }) { Icon(if (favorites.contains(st.id)) Icons.Filled.Favorite else Icons.Filled.FavoriteBorder, contentDescription = "Favorito", tint = if (favorites.contains(st.id)) Color(0xFFEF4444) else MaterialTheme.colorScheme.onSurface) }
                }
            }
        }
    }
}
@Composable
fun TvScreen() {
    val context = LocalContext.current
    var selected by remember { mutableStateOf(tvChannels.first()) }
    LazyColumn(Modifier.fillMaxSize().padding(12.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        item {
            Card(shape = RoundedCornerShape(18.dp)) {
                Column {
                    Box(Modifier.fillMaxWidth().height(220.dp).background(Color.Black), contentAlignment = Alignment.Center) {
                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                            Icon(Icons.Filled.LiveTv, contentDescription = null, tint = Color.White, modifier = Modifier.size(44.dp))
                            Spacer(Modifier.height(8.dp))
                            Text(selected.name, color = Color.White, fontWeight = FontWeight.Bold)
                            Spacer(Modifier.height(6.dp))
                            Text("EN VIVO", color = Color(0xFFF87171), fontWeight = FontWeight.Bold)
                            Spacer(Modifier.height(10.dp))
                            Button(onClick = { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(selected.url))) }) { Text("Ver canal") }
                        }
                    }
                    Column(Modifier.padding(14.dp)) { Text(selected.name, fontWeight = FontWeight.Bold, fontSize = 18.sp); Text(selected.desc, fontSize = 13.sp, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.75f)) }
                }
            }
        }
        item { Text("Canales", fontWeight = FontWeight.Bold, fontSize = 18.sp) }
        itemsIndexed(tvChannels) { i, ch ->
            val active = ch.name == selected.name
            Card(modifier = Modifier.fillMaxWidth().clickable { selected = ch }, colors = CardDefaults.cardColors(containerColor = if (active) MaterialTheme.colorScheme.primary.copy(alpha = 0.14f) else MaterialTheme.colorScheme.surface)) {
                Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                    Text("${i + 1}", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
                    Spacer(Modifier.width(12.dp))
                    Column(Modifier.weight(1f)) { Text(ch.name, fontWeight = FontWeight.SemiBold); Text(ch.desc, fontSize = 12.sp, maxLines = 1, overflow = TextOverflow.Ellipsis) }
                    Text("EN VIVO", color = Color(0xFFEF4444), fontSize = 10.sp, fontWeight = FontWeight.Black)
                }
            }
        }
    }
}

@Composable
fun MusicPlayerScreen() {
    val context = LocalContext.current
    val tracks = listOf("Parranda y Son" to SAMPLE_AUDIO, "Discografía 1998" to SAMPLE_AUDIO, "Constelaciones" to SAMPLE_AUDIO)
    var index by remember { mutableStateOf(0) }
    var playing by remember { mutableStateOf(false) }
    val player = remember { MediaPlayer().apply { setAudioAttributes(AudioAttributes.Builder().setContentType(AudioAttributes.CONTENT_TYPE_MUSIC).setUsage(AudioAttributes.USAGE_MEDIA).build()) } }
    DisposableEffect(Unit) { onDispose { runCatching { player.release() } } }
    fun play(i: Int) {
        index = (i + tracks.size) % tracks.size
        runCatching { player.reset(); player.setDataSource(context, Uri.parse(tracks[index].second)); player.setOnPreparedListener { it.start(); playing = true }; player.prepareAsync() }
    }
    fun toggle() { if (playing) { runCatching { player.pause() }; playing = false } else { if (player.duration > 0) { player.start(); playing = true } else play(index) } }
    Column(Modifier.fillMaxSize().padding(20.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Card(shape = RoundedCornerShape(24.dp)) {
            Column(Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Icon(Icons.Filled.LibraryMusic, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(56.dp))
                Text("Reproductor de música", fontWeight = FontWeight.Bold)
                Text(tracks[index].first, fontSize = 22.sp, fontWeight = FontWeight.Black)
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Button(onClick = { play(index - 1) }) { Text("Anterior") }
                    Button(onClick = { toggle() }) { Text(if (playing) "Pausar" else "Play") }
                    Button(onClick = { play(index + 1) }) { Text("Siguiente") }
                }
            }
        }
        Text("Lista de reproducción", fontWeight = FontWeight.Bold)
        tracks.forEachIndexed { i, (name, _) ->
            Card(modifier = Modifier.fillMaxWidth().clickable { play(i) }, colors = CardDefaults.cardColors(containerColor = if (i == index) MaterialTheme.colorScheme.primary.copy(alpha = 0.14f) else MaterialTheme.colorScheme.surface)) {
                Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) { Text("${i + 1}", color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.Bold); Spacer(Modifier.width(12.dp)); Text(name) }
            }
        }
    }
}

@Composable
fun VideoPlayerScreen() {
    val videos = listOf("Big Buck Bunny" to SAMPLE_VIDEO, "Callejones T1E01" to SAMPLE_VIDEO)
    var index by remember { mutableStateOf(0) }
    Column(Modifier.fillMaxSize().padding(12.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Card(shape = RoundedCornerShape(18.dp)) {
            Column {
                AndroidView(factory = { ctx -> VideoView(ctx).apply { setVideoURI(Uri.parse(videos[index].second)); setOnPreparedListener { mp -> mp.isLooping = false; start() } } }, update = { view -> view.setVideoURI(Uri.parse(videos[index].second)); view.start() }, modifier = Modifier.fillMaxWidth().height(230.dp))
                Column(Modifier.padding(14.dp)) { Text(videos[index].first, fontWeight = FontWeight.Bold, fontSize = 18.sp); Text("Películas y series", color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f)) }
            }
        }
        Text("Lista", fontWeight = FontWeight.Bold)
        videos.forEachIndexed { i, (name, _) ->
            Card(modifier = Modifier.fillMaxWidth().clickable { index = i }, colors = CardDefaults.cardColors(containerColor = if (i == index) MaterialTheme.colorScheme.primary.copy(alpha = 0.14f) else MaterialTheme.colorScheme.surface)) {
                Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) { Icon(Icons.Filled.Movie, null, tint = MaterialTheme.colorScheme.primary); Spacer(Modifier.width(10.dp)); Text(name, fontWeight = FontWeight.SemiBold) }
            }
        }
    }
}

@Composable
fun DocsScreen() {
    val books = listOf("El Flamboyán Rojo" to "Juan Carlos Díaz · PDF", "Casa Vieja" to "María Lilia García · EPUB", "Orígenes (audiolibro)" to "Juan René Betancourt · M4B")
    LazyColumn(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        item { Text("Estanquillo (Documentos / Libros)", fontWeight = FontWeight.Black, fontSize = 22.sp) }
        items(books) { (title, meta) ->
            Card { Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) { Icon(Icons.Filled.MenuBook, null, tint = MaterialTheme.colorScheme.primary); Spacer(Modifier.width(12.dp)); Column { Text(title, fontWeight = FontWeight.SemiBold); Text(meta, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f)) } } }
        }
    }
}

fun folderIconRes(name: String): Int = when (name) {
    "Aplicaciones" -> R.drawable.folder_aplicaciones
    "De mi terruño" -> R.drawable.folder_terruno
    "Educación para Todos" -> R.drawable.folder_educacion
    "Estanquillo" -> R.drawable.folder_estanquillo
    "Ludox" -> R.drawable.folder_ludox
    "Me Dicen Cuba" -> R.drawable.folder_me_dicen_cuba
    "Somos el Mundo" -> R.drawable.folder_somos_el_mundo
    "Utilisimo" -> R.drawable.folder_utilisimo
    else -> R.drawable.folder_default
}

@Composable
fun OfflineExplorerScreen(tree: MutableList<FsNode>) {
    var path by remember { mutableStateOf(listOf("mochila")) }
    fun currentList(): MutableList<FsNode> {
        var list = tree
        for (seg in path.drop(1)) { val next = list.firstOrNull { it.isDir && it.name == seg }; list = next?.children ?: mutableListOf() }
        return list
    }
    val items = currentList()
    Column(Modifier.fillMaxSize().padding(12.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            if (path.size > 1) IconButton(onClick = { path = path.dropLast(1) }) { Icon(Icons.Filled.ArrowBack, contentDescription = "Atrás") }
            Text(path.joinToString(" / "), fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
        }
        Spacer(Modifier.height(8.dp))
        LazyColumn(verticalArrangement = Arrangement.spacedBy(6.dp)) {
            items(items, key = { it.name + it.isDir }) { node ->
                val protected = path.size == 1 && ROOT_IMMUTABLE.contains(node.name)
                Card(modifier = Modifier.fillMaxWidth().clickable { if (node.isDir) path = path + node.name }) {
                    Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                        val section = if (path.size > 1) path[1] else node.name
                        Image(painter = painterResource(id = if (node.isDir) folderIconRes(section) else R.drawable.ic_file_default), contentDescription = null, modifier = Modifier.size(30.dp))
                        Spacer(Modifier.width(12.dp))
                        Column(Modifier.weight(1f)) { Text(node.name, fontWeight = FontWeight.SemiBold); Text(if (node.isDir) "${node.children.size} elementos" + if (protected) " · raíz" else "" else node.size, fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f)) }
                        if (!protected) IconButton(onClick = { items.remove(node) }) { Icon(Icons.Filled.Delete, contentDescription = "Eliminar") }
                    }
                }
            }
        }
    }
}

@Composable
fun BasketScreen() {
    Column(Modifier.fillMaxSize().padding(24.dp), horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.Center) {
        Icon(Icons.Filled.ShoppingBasket, null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(64.dp))
        Spacer(Modifier.height(12.dp))
        Text("Mis descargas", fontSize = 24.sp, fontWeight = FontWeight.Black)
        Spacer(Modifier.height(8.dp))
        Text("Tu cesta de descargas aparecerá aquí.", color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.75f))
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileSheet(onDismiss: () -> Unit, themeMode: ThemeMode, onMode: (ThemeMode) -> Unit) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    ModalBottomSheet(onDismissRequest = onDismiss, sheetState = sheetState) {
        Column(Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 8.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(Modifier.size(56.dp).clip(CircleShape).background(MaterialTheme.colorScheme.primary), contentAlignment = Alignment.Center) { Text("J", color = Color.White, fontWeight = FontWeight.Black, fontSize = 22.sp) }
                Spacer(Modifier.width(14.dp))
                Column { Text("Jordan Vega", fontWeight = FontWeight.Bold, fontSize = 18.sp); Text("Gestor de Mochila", color = MaterialTheme.colorScheme.primary, fontSize = 13.sp) }
            }
            HorizontalDivider(); Text("Tema de la app", fontWeight = FontWeight.Bold)
            ThemeMode.entries.forEach { mode -> Row(Modifier.fillMaxWidth().clickable { onMode(mode) }.padding(vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) { RadioButton(selected = themeMode == mode, onClick = { onMode(mode) }); Spacer(Modifier.width(8.dp)); Text(mode.label) } }
            Text("Automático: oscuro con ahorro de energía o batería baja (≤ 20%).", fontSize = 12.sp, color = MaterialTheme.colorScheme.onSurface.copy(alpha = 0.7f))
            Spacer(Modifier.height(20.dp))
        }
    }
}
