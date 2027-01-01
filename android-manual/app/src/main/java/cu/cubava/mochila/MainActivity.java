package cu.cubava.mochila;

import android.animation.ValueAnimator;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.SharedPreferences;
import android.graphics.Canvas;
import android.graphics.Color;
import android.graphics.LinearGradient;
import android.graphics.Paint;
import android.graphics.RectF;
import android.graphics.Shader;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.view.animation.LinearInterpolator;
import android.media.AudioAttributes;
import android.media.MediaPlayer;
import android.net.Uri;
import android.os.BatteryManager;
import android.os.Bundle;
import android.os.Handler;
import android.os.PowerManager;
import android.text.Editable;
import android.text.InputType;
import android.text.TextUtils;
import android.text.TextWatcher;
import android.view.Gravity;
import android.view.MotionEvent;
import android.view.View;
import android.view.ViewGroup;
import android.widget.*;
import java.util.*;

public class MainActivity extends Activity {

    static final String RADIO_STREAM = "https://icecast.teveo.cu/b3jbfThq";
    static final String SAMPLE_VIDEO = "https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4";
    static final String SAMPLE_AUDIO = "https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3";
    static final String WORKER_EMAIL = "correotrabajador@jovenclub.cu";
    static final String CLIENT_EMAIL = "usuariocliente@cubava.cu";
    static final String ECURED_URL = "https://www.ecured.cu/EcuRed:Enciclopedia_cubana";
    static final String LUDOX_URL = "http://ludox.cubava.cu/";
    static final String JOVENCLUB_URL = "https://www.jovenclub.cu";
    static final String SERVICES_URL = "https://www.jovenclub.cu/nuestros-servicios/";
    static final String FACEBOOK_URL = "https://www.facebook.com/PalacioCentral2";
    static final String WHATSAPP_URL = "https://whatsapp.com/channel/0029VatUaG0Bqbr08kGUBS2M";
    static final String MOCHILA_WEB_URL = "https://mochila.cubava.cu";

    static class Station { String id,name,desc,stream; Station(String i,String n,String d,String s){id=i;name=n;desc=d;stream=s;} }
    static class TvCh { String name,desc,url; TvCh(String n,String d,String u){name=n;desc=d;url=u;} }
    static class FsNode { String name; boolean dir; String size; ArrayList<FsNode> children=new ArrayList<FsNode>(); FsNode(String n,boolean d,String s){name=n;dir=d;size=s;} }
    static class Service { String cat,audience,title,desc,url,go; Service(String c,String a,String t,String d,String u,String g){cat=c;audience=a;title=t;desc=d;url=u;go=g;} }
    static Service svc(String c,String a,String t,String d,String u,String g){ return new Service(c,a,t,d,u,g); }
    static class Notif { int id; String kind,title,time; Screen target; Notif(int i,String k,String t,String tm,Screen s){id=i;kind=k;title=t;time=tm;target=s;} }

    final List<Station> stations = Arrays.asList(
        new Station("reloj","Radio Reloj","Radio Reloj en Vivo · La Habana, Cuba",RADIO_STREAM),
        new Station("jwTRp2MBqqrdsWy7","Radio Artemisa","Desde Artemisa.","https://icecast.teveo.cu/jwTRp2MBqqrdsWy7"),
        new Station("8zejrxvKXezkSnnK","Radio 26","Matanzas.","https://icecast.teveo.cu/8zejrxvKXezkSnnK"),
        new Station("g4bpuTEZNfR3VX7M","Radio COCO","El Periódico del Aire.","https://icecast.teveo.cu/g4bpuTEZNfR3VX7M"),
        new Station("BRrUwEVzQJ5gKDvb","Radio CMHW","La Reina Radial del Centro.","https://icecast.teveo.cu/BRrUwEVzQJ5gKDvb"),
        new Station("DVsB4YMCm5mQ9Db3","Radio Enciclopedia","Emisora cultural.","https://icecast.teveo.cu/DVsB4YMCm5mQ9Db3")
    );
    final List<TvCh> tvChannels = Arrays.asList(
        new TvCh("Canal Caribe","Canal informativo de la TV Cubana.","https://teveo.cu/live/video/d8wmFxA7rPfyctms"),
        new TvCh("Cubavisión","Canal matriz de la Televisión Cubana.","https://teveo.cu/live/video/G9bkUAyaJDwyJh5S"),
        new TvCh("Cubavisión Internacional","Transmite vía satélite desde La Habana.","https://teveo.cu/live/video/AKDdWvMTYzfsfnNJ"),
        new TvCh("Multivisión","Canal Multivisión.","https://teveo.cu/live/video/ubXyE5z29hgjJHSH"),
        new TvCh("Tele Rebelde","Canal de los deportes en Cuba.","https://teveo.cu/live/video/zeZmyVqvdkR4GWRu")
    );
    static final Set<String> ROOT_IMMUTABLE = new HashSet<String>(Arrays.asList(
        "Aplicaciones","De mi terruño","Educación para Todos","Estanquillo","Ludox","Me Dicen Cuba","Somos el Mundo","Utilisimo"
    ));

    final List<Service> services = Arrays.asList(
        svc("Servicios Sociales", "Personas", "Actividad con personas con discapacidad", "Cursos gratuitos de informática y programas específicos para personas con discapacidad, en las comunidades y en escuelas especiales.", "https://www.jovenclub.cu/servicio/actividad-a-personas-con-discapacidad/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Actividad%20con%20personas%20con%20discapacidad"),
        svc("Servicios Sociales", "Personas", "Actividad de Geroclub", "Cursos, talleres, charlas y visitas gratuitas para adultos mayores de 60 años, con temas de su interés y vinculados a las TIC.", "https://www.jovenclub.cu/servicio/actividad-de-geroclub/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Actividad%20de%20Geroclub"),
        svc("En Nuestros Joven Club", "Entidades", "Alojamiento de cursos a distancia", "Publicación de cursos a distancia de las entidades en la plataforma CursAD de Joven Club, con el tiempo de publicación que se contrate.", "https://www.jovenclub.cu/servicio/alojamiento-de-curso-a-distancia-en-plataforma-en-linea/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Alojamiento%20de%20cursos%20a%20distancia"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Alquiler de computadora", "Alquiler de una o varias computadoras por un período acordado con el jefe de la instalación. Dentro de la instalación incluye navegación nacional.", "https://www.jovenclub.cu/servicio/alquiler-de-computadora/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Alquiler%20de%20computadora"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Alquiler de dispositivos móviles (teléfonos celulares,tabletas o similares)", "Teléfonos celulares, tabletas y dispositivos similares por horas, dentro de las instalaciones. Fuera de ellas, solo para personas jurídicas.", "https://www.jovenclub.cu/servicio/alquiler-de-dispositivos-moviles-telefonos-celulares-tabletas-o-similares/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Alquiler%20de%20dispositivos%20m%C3%B3viles%20%28tel%C3%A9fonos%20celulares%2Ctabletas%20o%20similares%29"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Alquiler de locales", "Locales de Joven Club para reuniones, talleres y eventos, con computadora, asesoría, equipo de presentación y mobiliario si lo pide.", "https://www.jovenclub.cu/servicio/alquiler-de-locales/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Alquiler%20de%20locales"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Asesoría e Implementación", "Asesoramiento, implementación y configuración de software, clientes ligeros, redes y servidores, en el Joven Club o en el domicilio del cliente.", "https://www.jovenclub.cu/servicio/asesoria-e-implementacion/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Asesor%C3%ADa%20e%20Implementaci%C3%B3n"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Asistencia Informática", "Soporte técnico a domicilio: antivirus, descontaminación, instalación de aplicaciones y periféricos, y copia de información.", "https://www.jovenclub.cu/servicio/asistencia-informatica/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Asistencia%20Inform%C3%A1tica"),
        svc("Servicios Móviles", "Entidades y personas", "Asistencia informática a dispositivos móviles", "Revisión, diagnóstico, reparación y actualización de teléfonos y tabletas con herramientas de software.", "https://www.jovenclub.cu/servicio/asistencia-informatica-a-dispositivos-moviles/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Asistencia%20inform%C3%A1tica%20a%20dispositivos%20m%C3%B3viles"),
        svc("Servicios Sociales", "Personas", "Atención a niños talentosos", "Programas de estudio avanzados y gratuitos en diseño, programación y otras áreas para niños con alta capacidad intelectual.", "https://www.jovenclub.cu/servicio/atencion-a-ninos-talentos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Atenci%C3%B3n%20a%20ni%C3%B1os%20talentosos"),
        svc("Servicios Sociales", "Personas", "Círculo de interés", "Formación vocacional gratuita en informática, comunicaciones, electrónica, automática y robótica para niños de 6 a 13 años.", "https://www.jovenclub.cu/servicio/circulo-de-interes/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=C%C3%ADrculo%20de%20inter%C3%A9s"),
        svc("Servicios de Joven Club", "Entidades y personas", "Desarrollo e implementación de aplicaciones informáticas", "Desarrollo, implementación, capacitación y soporte de aplicaciones informáticas a la medida del cliente.", "https://www.jovenclub.cu/servicio/desarrollo-e-implementacion-de-aplicaciones-informaticas/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Desarrollo%20e%20implementaci%C3%B3n%20de%20aplicaciones%20inform%C3%A1ticas"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Descontaminación de dispositivos", "Revisión y limpieza de virus en memorias extraíbles y discos duros.", "https://www.jovenclub.cu/servicio/descontaminacion-de-dispositivos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Descontaminaci%C3%B3n%20de%20dispositivos"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Digitalización de imágenes y documentos", "Conversión de documentos e imágenes a formato digital, en las instalaciones que tienen los medios.", "https://www.jovenclub.cu/servicio/digitalizacion-de-imagenes-y-documentos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Digitalizaci%C3%B3n%20de%20im%C3%A1genes%20y%20documentos"),
        svc("Servicios Web", "Entidades y personas", "EcuRed", "Enciclopedia colaborativa cubana en español, abierta a quien quiera publicar y compartir conocimiento.", "https://www.jovenclub.cu/servicio/ecured-2/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=EcuRed"),
        svc("En Nuestros Joven Club", "Entidades", "Elaboración de plan de seguridad informática", "Plan de seguridad informática para entidades, a partir del análisis de riesgos y vulnerabilidades, listo en un mes.", "https://www.jovenclub.cu/servicio/elaboracion-de-planes-de-seguridad-informatica-clientes-juridicos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Elaboraci%C3%B3n%20de%20plan%20de%20seguridad%20inform%C3%A1tica"),
        svc("Servicios Web", "Entidades y personas", "Estanquillo", "Sitio para leer y descargar periódicos y revistas digitales, nacionales e internacionales, desde el dominio .cu.", "https://www.jovenclub.cu/servicio/estanquillo/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Estanquillo"),
        svc("En Nuestros Joven Club", "Personas", "Examen de suficiencia", "Valida tus conocimientos de informática y electrónica y obtén el título del programa sin cursar el proceso docente. Gratis para personas naturales.", "https://www.jovenclub.cu/servicio/examen-de-suficiencia/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Examen%20de%20suficiencia"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Gestión y copia de información digital", "Copia de paquetes de contenidos y materiales sobre temas de interés del cliente, en el Joven Club o a domicilio.", "https://www.jovenclub.cu/servicio/gestion-y-copia-de-informacion-digital/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Gesti%C3%B3n%20y%20copia%20de%20informaci%C3%B3n%20digital"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Impresión de documentos", "Impresión de documentos de texto e imágenes en las instalaciones que tienen las condiciones.", "https://www.jovenclub.cu/servicio/impresion-de-documentos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Impresi%C3%B3n%20de%20documentos"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Instalación de aplicaciones", "Instalación y actualización de aplicaciones en tu computadora, dentro de la instalación o en el domicilio del cliente.", "https://www.jovenclub.cu/servicio/instalacion-de-aplicaciones/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Instalaci%C3%B3n%20de%20aplicaciones"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Instalación de periféricos", "Puesta en marcha de los periféricos de la computadora, con búsqueda y actualización de drivers, dentro o fuera del Joven Club.", "https://www.jovenclub.cu/servicio/instalacion-de-perifericos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Instalaci%C3%B3n%20de%20perif%C3%A9ricos"),
        svc("En Nuestros Joven Club", "Personas", "Juegos en equipos de simulación de SIMPRO", "Juegos en equipos de simulación fabricados por SIMPRO, de cualquier generación, atendidos por un instructor.", "https://www.jovenclub.cu/servicio/juegos-en-equipos-de-simulacion-de-simpro/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Juegos%20en%20equipos%20de%20simulaci%C3%B3n%20de%20SIMPRO"),
        svc("En Nuestros Joven Club", "Personas", "Juegos en equipos de simulación de XETID", "Juegos de pelota, fútbol, carreras de autos y bolos en equipos XETID, que se manejan con movimientos del cuerpo.", "https://www.jovenclub.cu/servicio/juegos-en-equipos-de-simulacion-de-xetid/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Juegos%20en%20equipos%20de%20simulaci%C3%B3n%20de%20XETID"),
        svc("En Nuestros Joven Club", "Personas", "Juegos en equipos electrónicos", "Ocio y esparcimiento en equipos de juego como carritos y consolas, dentro de la instalación.", "https://www.jovenclub.cu/servicio/juegos-en-equipos-electronicos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Juegos%20en%20equipos%20electr%C3%B3nicos"),
        svc("Servicios Web", "Entidades y personas", "Ludox", "Plataforma en línea de videojuegos de Joven Club para jugar desde la web, en móviles, tablets o PC, con o sin conexión.", "https://www.jovenclub.cu/servicio/ludox/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Ludox"),
        svc("Servicios Web", "Entidades y personas", "Mochila", "Paquete gratuito de entre 300 y 490 GB con cine, música, libros, aplicaciones, cursos, videojuegos y más, que se distribuye en todos los Joven Club.", "https://www.jovenclub.cu/servicio/mochila/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Mochila"),
        svc("En Nuestros Joven Club", "Personas", "Navegación y correo electrónico nacional", "Navegación nacional, correo @cubava.cu, mensajería y juegos de la red de Joven Club. No incluye internet internacional.", "https://www.jovenclub.cu/servicio/navegacion-y-correo-electronico-nacional/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Navegaci%C3%B3n%20y%20correo%20electr%C3%B3nico%20nacional"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Postproducción de audiovisuales", "Edición de material audiovisual: animación, música, cambio de formato y montaje de fotos, videos y textos.", "https://www.jovenclub.cu/servicio/postproduccion-de-audiovisuales/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Postproducci%C3%B3n%20de%20audiovisuales"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Proyección de audiovisuales para la proyección 3D o superior", "Proyecciones en 3D o superior de interés personal o profesional, y presentación en vivo de eventos, en el local de la instalación.", "https://www.jovenclub.cu/servicio/proyeccion-de-audiovisuales-para-la-proyeccion-3d-o-superior/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Proyecci%C3%B3n%20de%20audiovisuales%20para%20la%20proyecci%C3%B3n%203D%20o%20superior"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Proyección de audiovisuales por la proyección convencional", "Proyecciones audiovisuales de interés personal o profesional y presentación en vivo de eventos, en el local de la instalación.", "https://www.jovenclub.cu/servicio/proyeccion-de-audiovisuales/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Proyecci%C3%B3n%20de%20audiovisuales%20por%20la%20proyecci%C3%B3n%20convencional"),
        svc("Servicios Web", "Entidades y personas", "Proyecto CubaVa", "Red social cubana para compartir texto, imagen, audio y video, chatear con amigos y crear grupos de interés.", "https://www.jovenclub.cu/servicio/proyecto-cubava/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Proyecto%20CubaVa"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Recuperación de información digital", "Recuperación de información dañada o perdida en el dispositivo del cliente, en el Joven Club o a domicilio. Solo se cobra si el resultado es satisfactorio.", "https://www.jovenclub.cu/servicio/recuperacion-de-informacion-digital/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Recuperaci%C3%B3n%20de%20informaci%C3%B3n%20digital"),
        svc("Servicios Web", "Entidades y personas", "Reflejos", "Plataforma que aloja en el dominio .cu los blogs de los cubanos, en servidores nacionales.", "https://www.jovenclub.cu/servicio/reflejos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Reflejos"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Restauración digital de imágenes y documentos", "Mejora de imágenes y documentos y reparación de sus daños, a partir de archivos digitales o impresos.", "https://www.jovenclub.cu/servicio/restauracion-digital-de-imagenes-y-documentos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Restauraci%C3%B3n%20digital%20de%20im%C3%A1genes%20y%20documentos"),
        svc("Servicios Web", "Entidades y personas", "Revista Tino", "Publicación oficial de Joven Club sobre informática, electrónica y la informatización de la sociedad, con ISSN.", "https://www.jovenclub.cu/servicio/revista-tino/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Revista%20Tino"),
        svc("Servicios a Terceros", "Personas", "Servicio de acceso a la navegación y correo Nauta", "Navegación en internet con una cuenta Nauta personal, desde una computadora de la instalación.", "https://www.jovenclub.cu/servicio/servicio-de-acceso-a-la-navegacion-y-correo-nauta/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Servicio%20de%20acceso%20a%20la%20navegaci%C3%B3n%20y%20correo%20Nauta"),
        svc("Fuera de las instalaciones", "Personas", "Servicio WiFi a redes privadas de personas naturales", "Acceso por WiFi a los servicios y contenidos de la red de Joven Club para usuarios de redes privadas de personas naturales.", "https://www.jovenclub.cu/servicio/servicio-wifi-a-redes-privadas-de-personas-naturales/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Servicio%20WiFi%20a%20redes%20privadas%20de%20personas%20naturales"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Servicios de Cursos", "Cursos de informática y electrónica, presenciales o semipresenciales, de 24 horas de clase como mínimo. Gratis para personas naturales.", "https://www.jovenclub.cu/servicio/servicios-de-cursos/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Servicios%20de%20Cursos"),
        svc("Servicios a Terceros", "Entidades", "Servicios profesionales", "Personal profesional en tecnologías de la información para asistencia de cómputo, desarrollo de aplicaciones y servicios telemáticos.", "https://www.jovenclub.cu/servicio/servicios-profesionales/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Servicios%20profesionales"),
        svc("En Nuestros Joven Club", "Personas", "Tiempo de Máquina", "Uso de una computadora de la instalación para trabajar, jugar o practicar, con ayuda del instructor si hace falta.", "https://www.jovenclub.cu/servicio/tiempo-de-maquina/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Tiempo%20de%20M%C3%A1quina"),
        svc("En Nuestros Joven Club", "Personas", "Torneo de juegos en línea", "Torneos en vivo de juegos en línea para competir contra otros jugadores o equipos de la red de Joven Club.", "https://www.jovenclub.cu/servicio/torneo-de-juegos-en-linea/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Torneo%20de%20juegos%20en%20l%C3%ADnea"),
        svc("En Nuestros Joven Club", "Personas", "Validación de certificados para operador de microcomputadoras", "Obtén el título de Operador de microcomputadoras, para Windows o GNU/Linux, en tu Joven Club.", "https://www.jovenclub.cu/servicio/validacion-de-certificados-para-operador-de-microcomputadoras/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Validaci%C3%B3n%20de%20certificados%20para%20operador%20de%20microcomputadoras"),
        svc("En Nuestros Joven Club", "Entidades y personas", "Venta de Licencia de Antivirus Segurmática", "Licencias del antivirus Segurmática, personales o corporativas, para computadoras y móviles, con validez de un año.", "https://www.jovenclub.cu/servicio/venta-de-licencia-de-antivirus-segurmatica/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Venta%20de%20Licencia%20de%20Antivirus%20Segurm%C3%A1tica"),
        svc("Servicios a Terceros", "Personas", "Ventas de tarjetas y cupones de recarga de ETECSA", "Tarjetas y cupones de recarga de ETECSA en las instalaciones de Joven Club, que actúa como agente intermediario.", "https://www.jovenclub.cu/servicio/ventas-de-tarjetas-y-cupones-de-recarga-de-etecsa/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Ventas%20de%20tarjetas%20y%20cupones%20de%20recarga%20de%20ETECSA"),
        svc("En Nuestros Joven Club", "Entidades", "Videoconferencia en la red de Joven Club", "Videoconferencia entre varias instalaciones de Joven Club conectadas a la vez, en audio o en video, para reuniones de trabajo.", "https://www.jovenclub.cu/servicio/videoconferencia-en-la-red-de-joven-club/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Videoconferencia%20en%20la%20red%20de%20Joven%20Club"),
        svc("En Nuestros Joven Club", "Personas", "Videollamada en la red de Joven Club", "Videollamada de audio o video entre dos o más instalaciones de Joven Club conectadas a la vez.", "https://www.jovenclub.cu/servicio/videollamada-en-la-red-de-joven-club/", "https://www.jovenclub.cu/solicitar-servicios/?pedido=Videollamada%20en%20la%20red%20de%20Joven%20Club")
    );

    // Avisos de la campanita: mismos datos base que el store de la web
    // (el backend aun no expone endpoint de notificaciones). La campanita solo
    // aparece si esta lista tiene contenido.
    final List<Notif> notifications = Arrays.asList(
        new Notif(1, "movie",      "Mochila Studios subió «El Último Horizonte»",            "hace 2 horas", Screen.VIDEO),
        new Notif(2, "serie",      "Nueva temporada de «Distrito Salvaje» ya disponible",   "hace 1 día",   Screen.VIDEO),
        new Notif(3, "collection", "Colección destacada: «Somos el mundo»",                  "hace 2 días",  Screen.DOCS),
        new Notif(4, "music",      "Mar Abierto estrenó el álbum «Constelaciones»",         "hace 4 días",  Screen.MUSIC),
        new Notif(5, "radio",      "Emisora en vivo: programación renovada cada semana",     "hace 6 días",  Screen.RADIO),
        new Notif(6, "movie",      "«Hijos del Eclipse» lidera las tendencias de la semana", "hace 1 semana",Screen.VIDEO)
    );

    enum Screen { LAUNCHER, RADIO, TV, MUSIC, VIDEO, DOCS, OFFLINE, BASKET, SERVICES, LOGIN }
    enum ThemeMode { AUTO, LIGHT, DARK }

    FrameLayout root;
    LinearLayout mainCol;
    FrameLayout content;
    LinearLayout leftDrawer, rightDrawer;
    View scrim;
    TextView titleView;
    ImageButton themeBtn;
    View divider;
    View topBar;
    ScrollView scrollWrap;
    FrameLayout bellWrap;
    TextView bellBadge;
    View notifScrim;
    LinearLayout notifPanel;
    boolean notifOpen = false;

    Screen screen = Screen.LAUNCHER;
    ThemeMode themeMode = ThemeMode.AUTO;
    boolean dark = true;
    boolean showingSplash = true;
    String userName = null, userEmail = null;
    String loginEmail = "", loginPass = "";
    final Set<String> favorites = new HashSet<String>();
    final ArrayList<String> downloads = new ArrayList<String>();
    boolean servicesMenuOpen = false;
    boolean socialMenuOpen = false;
    ArrayList<FsNode> offlineTree;
    ArrayList<String> fsPath = new ArrayList<String>();

    // radio
    MediaPlayer radioPlayer;
    int radioIndex = 0; boolean radioPlaying=false; boolean radioLoading=false; String radioError=null;
    // music
    MediaPlayer musicPlayer;
    int musicIndex = 0; boolean musicPlaying=false;
    final String[] musicNames = new String[]{"Parranda y Son","Discografía 1998","Constelaciones"};
    // video
    VideoView videoView;
    int videoIndex = 0;
    final String[] videoNames = new String[]{"Big Buck Bunny","Callejones T1E01"};

    BroadcastReceiver powerReceiver;
    float downX, downY; boolean tracking=false, swallowing=false;

    @Override protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        SharedPreferences sp = getSharedPreferences("mochila", MODE_PRIVATE);
        userName = sp.getString("user_name", null);
        userEmail = sp.getString("user_email", null);
        offlineTree = defaultOfflineTree();
        fsPath.add("mochila");
        buildUi();
        setContentView(root);
        applyTheme();
        showSplash();
        registerPowerReceiver();
    }

    @Override protected void onDestroy() {
        super.onDestroy();
        try { unregisterReceiver(powerReceiver); } catch (Exception ignored) {}
        releaseRadio(); releaseMusic();
    }

    void registerPowerReceiver() {
        powerReceiver = new BroadcastReceiver() { @Override public void onReceive(Context c, Intent i) {
            if (themeMode==ThemeMode.AUTO) {
                boolean before = dark;
                applyTheme();
                if (before != dark) { buildRightDrawer(); render(); }
            }
        } };
        IntentFilter f = new IntentFilter();
        f.addAction(PowerManager.ACTION_POWER_SAVE_MODE_CHANGED);
        f.addAction(Intent.ACTION_BATTERY_CHANGED);
        f.addAction(Intent.ACTION_BATTERY_LOW);
        f.addAction(Intent.ACTION_BATTERY_OKAY);
        registerReceiver(powerReceiver, f);
    }

    boolean isAutoDark() {
        PowerManager pm = (PowerManager) getSystemService(Context.POWER_SERVICE);
        boolean saver = pm != null && pm.isPowerSaveMode();
        Intent bi = registerReceiver(null, new IntentFilter(Intent.ACTION_BATTERY_CHANGED));
        int pct = 100;
        if (bi != null) { int l = bi.getIntExtra(BatteryManager.EXTRA_LEVEL,-1); int s = bi.getIntExtra(BatteryManager.EXTRA_SCALE,-1); if (l>=0 && s>0) pct = l*100/s; }
        return saver || pct <= 20;
    }
    void applyTheme() {
        dark = (themeMode==ThemeMode.AUTO) ? isAutoDark() : (themeMode==ThemeMode.DARK);
        int bg = Color.parseColor(dark?"#0F0F14":"#F8F7FC");
        root.setBackgroundColor(bg);
        mainCol.setBackgroundColor(bg);
        titleView.setTextColor(Color.parseColor(dark?"#F3F4F6":"#1F1F28"));
        leftDrawer.setBackgroundColor(Color.parseColor(dark?"#18181F":"#FFFFFF"));
        rightDrawer.setBackgroundColor(Color.parseColor(dark?"#18181F":"#FFFFFF"));
        if (divider != null) divider.setBackgroundColor(Color.parseColor(dark?"#33333D":"#E5E7EB"));
        if (themeBtn != null) {
            themeBtn.setImageResource(dark ? R.drawable.ic_theme_sun : R.drawable.ic_theme_moon);
            themeBtn.setContentDescription(dark ? "Activar modo claro" : "Activar modo oscuro");
        }
    }
    void toggleTheme() {
        themeMode = dark ? ThemeMode.LIGHT : ThemeMode.DARK;
        applyTheme();
        buildRightDrawer();
        render();
    }

    int C(String hex){ return Color.parseColor(hex); }
    int bg(){ return C(dark?"#0F0F14":"#F8F7FC"); }
    int surface(){ return C(dark?"#23232D":"#FFFFFF"); }
    int text(){ return C(dark?"#F3F4F6":"#1F1F28"); }
    int muted(){ return C(dark?"#9CA3AF":"#6B7280"); }
    int primary(){ return C("#7C3AED"); }

    GradientDrawable round(int color, int radiusDp){ GradientDrawable d=new GradientDrawable(); d.setColor(color); d.setCornerRadius(dp(radiusDp)); return d; }

    int dp(int v){ return (int)(v * getResources().getDisplayMetrics().density); }

    void buildUi() {
        root = new FrameLayout(this);
        mainCol = new LinearLayout(this); mainCol.setOrientation(LinearLayout.VERTICAL);
        // top bar
        LinearLayout top = new LinearLayout(this); top.setOrientation(LinearLayout.HORIZONTAL); top.setGravity(Gravity.CENTER_VERTICAL);
        top.setPadding(dp(8), dp(10), dp(8), dp(10));
        topBar = top;
        ImageButton menuBtn = iconBtn(R.drawable.ic_menu); menuBtn.setContentDescription("Menú"); menuBtn.setOnClickListener(v -> openLeft());
        titleView = new TextView(this); titleView.setText("Mochila"); titleView.setTextSize(20); titleView.setTypeface(Typeface.DEFAULT_BOLD);
        LinearLayout.LayoutParams tLp = new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f); tLp.leftMargin=dp(8);
        themeBtn = iconBtn(R.drawable.ic_theme_sun); themeBtn.setOnClickListener(v -> toggleTheme());
        ImageButton panelBtn = iconBtn(R.drawable.ic_panel); panelBtn.setContentDescription("Panel de control"); panelBtn.setOnClickListener(v -> openRight());
        ImageButton profileBtn = iconBtn(R.drawable.ic_user); profileBtn.setContentDescription("Perfil"); profileBtn.setOnClickListener(v -> openAccount());
        // Campanita de notificaciones: solo existe (visible) si hay avisos reales
        bellWrap = new FrameLayout(this);
        ImageButton bellBtn = iconBtn(R.drawable.ic_bell); bellBtn.setContentDescription("Notificaciones");
        bellBtn.setOnClickListener(v -> toggleNotifPanel());
        bellWrap.addView(bellBtn, new FrameLayout.LayoutParams(dp(44), dp(44)));
        bellBadge = new TextView(this);
        bellBadge.setTextSize(9); bellBadge.setTypeface(Typeface.DEFAULT_BOLD); bellBadge.setTextColor(Color.WHITE);
        bellBadge.setGravity(Gravity.CENTER);
        GradientDrawable badgeBg = new GradientDrawable(); badgeBg.setShape(GradientDrawable.OVAL); badgeBg.setColor(C("#EF4444"));
        bellBadge.setBackground(badgeBg);
        FrameLayout.LayoutParams bbLp = new FrameLayout.LayoutParams(dp(16), dp(16));
        bbLp.gravity = Gravity.TOP | Gravity.END; bbLp.topMargin = dp(5); bbLp.rightMargin = dp(3);
        bellWrap.addView(bellBadge, bbLp);
        bellWrap.setVisibility(View.GONE);
        top.addView(menuBtn); top.addView(titleView, tLp); top.addView(bellWrap); top.addView(themeBtn); top.addView(panelBtn); top.addView(profileBtn);
        mainCol.addView(top, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        divider = new View(this); divider.setBackgroundColor(C("#33333D")); mainCol.addView(divider, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(1)));

        scrollWrap = new ScrollView(this); scrollWrap.setFillViewport(true);
        content = new FrameLayout(this);
        scrollWrap.addView(content, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        mainCol.addView(scrollWrap, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));

        root.addView(mainCol, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        // scrim
        scrim = new View(this); scrim.setBackgroundColor(Color.parseColor("#88000000")); scrim.setVisibility(View.GONE);
        scrim.setOnClickListener(v -> closeDrawers());
        root.addView(scrim, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        // left drawer
        leftDrawer = new LinearLayout(this); leftDrawer.setOrientation(LinearLayout.VERTICAL); leftDrawer.setPadding(dp(16), dp(30), dp(16), dp(16));
        FrameLayout.LayoutParams lLp = new FrameLayout.LayoutParams(dp(290), ViewGroup.LayoutParams.MATCH_PARENT);
        leftDrawer.setVisibility(View.GONE); root.addView(leftDrawer, lLp);

        // right drawer
        rightDrawer = new LinearLayout(this); rightDrawer.setOrientation(LinearLayout.VERTICAL); rightDrawer.setPadding(dp(16), dp(30), dp(16), dp(16));
        FrameLayout.LayoutParams rLp = new FrameLayout.LayoutParams(dp(300), ViewGroup.LayoutParams.MATCH_PARENT); rLp.gravity = Gravity.END;
        rightDrawer.setVisibility(View.GONE); root.addView(rightDrawer, rLp);

        // Capa de notificaciones (tendedera que cuelga de la campanita)
        notifScrim = new View(this); notifScrim.setBackgroundColor(Color.parseColor("#66000000"));
        notifScrim.setVisibility(View.GONE); notifScrim.setOnClickListener(v -> closeNotifPanel());
        root.addView(notifScrim, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        notifPanel = new LinearLayout(this); notifPanel.setOrientation(LinearLayout.VERTICAL);
        notifPanel.setVisibility(View.GONE);
        FrameLayout.LayoutParams nLp = new FrameLayout.LayoutParams(dp(320), ViewGroup.LayoutParams.WRAP_CONTENT);
        nLp.gravity = Gravity.TOP | Gravity.END; nLp.topMargin = dp(58); nLp.rightMargin = dp(10);
        root.addView(notifPanel, nLp);

        buildLeftDrawer();
        buildRightDrawer();
        updateBellBadge();
    }

    // ---------------- NOTIFICACIONES (CAMPANITA) ----------------
    Set<String> notifReadSet() {
        return new HashSet<String>(getSharedPreferences("mochila", MODE_PRIVATE).getStringSet("notif_read", new HashSet<String>()));
    }
    void saveNotifRead(Set<String> ids) {
        getSharedPreferences("mochila", MODE_PRIVATE).edit().putStringSet("notif_read", ids).apply();
    }
    boolean isNotifRead(int id) { return notifReadSet().contains(String.valueOf(id)); }
    int unreadNotifCount() {
        int n = 0;
        for (Notif x : notifications) if (!isNotifRead(x.id)) n++;
        return n;
    }
    void markNotifRead(int id) {
        Set<String> s = notifReadSet(); s.add(String.valueOf(id)); saveNotifRead(s);
    }
    void markAllNotifRead() {
        Set<String> s = new HashSet<String>();
        for (Notif x : notifications) s.add(String.valueOf(x.id));
        saveNotifRead(s);
    }
    // La campanita solo existe si hay al menos una notificacion; el badge cuenta las no leidas
    void updateBellBadge() {
        if (bellWrap == null) return;
        bellWrap.setVisibility(notifications.isEmpty() ? View.GONE : View.VISIBLE);
        int n = unreadNotifCount();
        if (bellBadge != null) {
            if (n > 0) { bellBadge.setVisibility(View.VISIBLE); bellBadge.setText(n > 9 ? "9+" : String.valueOf(n)); }
            else bellBadge.setVisibility(View.GONE);
        }
    }
    void toggleNotifPanel() { if (notifOpen) closeNotifPanel(); else openNotifPanel(); }
    void openNotifPanel() {
        closeDrawers();
        notifOpen = true;
        refreshNotifPanel();
        notifScrim.setVisibility(View.VISIBLE);
        notifPanel.setVisibility(View.VISIBLE);
        notifPanel.bringToFront();
        notifScrim.bringToFront();
        notifPanel.bringToFront();
    }
    void closeNotifPanel() {
        notifOpen = false;
        if (notifPanel != null) notifPanel.setVisibility(View.GONE);
        if (notifScrim != null) notifScrim.setVisibility(View.GONE);
    }
    String[] notifKind(String kind) {
        // {icono nav, color}
        if ("serie".equals(kind))      return new String[]{ "tv", "#FBBF24" };
        if ("music".equals(kind))      return new String[]{ "music", "#22D3EE" };
        if ("collection".equals(kind)) return new String[]{ "docs", "#60A5FA" };
        if ("radio".equals(kind))      return new String[]{ "radio", "#FB7185" };
        if ("document".equals(kind))   return new String[]{ "docs", "#34D399" };
        return new String[]{ "movie", "#F472B6" };
    }
    int notifIconRes(String key) {
        if ("tv".equals(key)) return R.drawable.nav_tv;
        if ("music".equals(key)) return R.drawable.nav_musica;
        if ("radio".equals(key)) return R.drawable.nav_radio;
        if ("docs".equals(key)) return R.drawable.nav_documentos;
        return R.drawable.nav_peliculas;
    }
    void refreshNotifPanel() {
        notifPanel.removeAllViews();
        GradientDrawable card = round(surface(), 20);
        card.setStroke(Math.max(1, dp(1)), alpha(C("#7C3AED"), dark ? 0.35f : 0.22f));
        notifPanel.setBackground(card);
        notifPanel.setElevation(dp(16));
        notifPanel.setPadding(0, 0, 0, 0);

        // Cabecera
        LinearLayout head = new LinearLayout(this); head.setOrientation(LinearLayout.HORIZONTAL); head.setGravity(Gravity.CENTER_VERTICAL);
        head.setPadding(dp(14), dp(12), dp(10), dp(10));
        TextView title = new TextView(this); title.setText("Notificaciones"); title.setTextSize(17); title.setTypeface(Typeface.DEFAULT_BOLD); title.setTextColor(text());
        head.addView(title, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
        int unread = unreadNotifCount();
        if (unread > 0) {
            TextView pill = new TextView(this); pill.setText(unread + (unread == 1 ? " nueva" : " nuevas"));
            pill.setTextSize(10); pill.setTypeface(Typeface.DEFAULT_BOLD); pill.setTextColor(C(dark ? "#C4B5FD" : "#6D28D9"));
            GradientDrawable pb = round(alpha(C("#7C3AED"), dark ? 0.28f : 0.12f), 10);
            pill.setBackground(pb); pill.setPadding(dp(8), dp(3), dp(8), dp(3));
            LinearLayout.LayoutParams pLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            pLp.rightMargin = dp(8);
            head.addView(pill, pLp);
        }
        TextView mark = new TextView(this); mark.setText("Marcar leídas"); mark.setTextSize(12); mark.setTypeface(Typeface.DEFAULT_BOLD);
        mark.setTextColor(unread > 0 ? C(dark ? "#C4B5FD" : "#7C3AED") : muted());
        mark.setPadding(dp(6), dp(6), dp(6), dp(6));
        mark.setOnClickListener(v -> { markAllNotifRead(); refreshNotifPanel(); updateBellBadge(); });
        head.addView(mark);
        TextView close = new TextView(this); close.setText("✕"); close.setTextSize(16); close.setTextColor(muted());
        close.setPadding(dp(8), dp(6), dp(6), dp(6));
        close.setOnClickListener(v -> closeNotifPanel());
        head.addView(close);
        notifPanel.addView(head);

        View div1 = new View(this); div1.setBackgroundColor(alpha(muted(), 0.25f));
        notifPanel.addView(div1, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(1)));

        // Lista con altura maxima dinamica para que la tarjeta nunca rebase la pantalla
        MaxHeightScrollView sv = new MaxHeightScrollView(this);
        int maxList = (root != null ? root.getHeight() : dp(700)) - dp(196);
        if (maxList < dp(150)) maxList = dp(150);
        sv.setMaxHeight(maxList);
        sv.setVerticalScrollBarEnabled(false);
        LinearLayout list = new LinearLayout(this); list.setOrientation(LinearLayout.VERTICAL);
        list.setPadding(dp(8), dp(8), dp(8), dp(8));
        for (final Notif n : notifications) {
            final boolean isUnread = !isNotifRead(n.id);
            LinearLayout row = new LinearLayout(this); row.setOrientation(LinearLayout.HORIZONTAL); row.setGravity(Gravity.CENTER_VERTICAL);
            row.setPadding(dp(8), dp(9), dp(8), dp(9));
            if (isUnread) row.setBackground(round(alpha(C("#7C3AED"), dark ? 0.16f : 0.07f), 14));
            String[] k = notifKind(n.kind);
            row.addView(iconTile(notifIconRes(k[0]), k[1], 40, 26));
            LinearLayout col = new LinearLayout(this); col.setOrientation(LinearLayout.VERTICAL);
            LinearLayout.LayoutParams cLp = new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f); cLp.leftMargin = dp(10); cLp.rightMargin = dp(6);
            TextView tt = new TextView(this); tt.setText(n.title); tt.setTextSize(13); tt.setTextColor(text());
            tt.setTypeface(isUnread ? Typeface.DEFAULT_BOLD : Typeface.DEFAULT);
            tt.setMaxLines(2); tt.setEllipsize(TextUtils.TruncateAt.END);
            col.addView(tt);
            LinearLayout meta = new LinearLayout(this); meta.setOrientation(LinearLayout.HORIZONTAL); meta.setGravity(Gravity.CENTER_VERTICAL);
            if (isUnread) {
                View dot = new View(this);
                GradientDrawable dbg = new GradientDrawable(); dbg.setShape(GradientDrawable.OVAL); dbg.setColor(C("#7C3AED"));
                dot.setBackground(dbg);
                LinearLayout.LayoutParams dLp = new LinearLayout.LayoutParams(dp(7), dp(7)); dLp.rightMargin = dp(6);
                meta.addView(dot, dLp);
            }
            TextView tm = new TextView(this); tm.setText(n.time); tm.setTextSize(11); tm.setTextColor(muted());
            meta.addView(tm);
            col.addView(meta);
            row.addView(col, cLp);
            row.setOnClickListener(v -> {
                markNotifRead(n.id);
                updateBellBadge();
                closeNotifPanel();
                if (n.target != null) { screen = n.target; render(); }
            });
            LinearLayout.LayoutParams rLp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            rLp.bottomMargin = dp(3);
            list.addView(row, rLp);
        }
        sv.addView(list, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        notifPanel.addView(sv, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));

        View div2 = new View(this); div2.setBackgroundColor(alpha(muted(), 0.25f));
        notifPanel.addView(div2, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(1)));
        TextView all = new TextView(this); all.setText("Ver todas las notificaciones →"); all.setTextSize(12); all.setTypeface(Typeface.DEFAULT_BOLD);
        all.setTextColor(C(dark ? "#C4B5FD" : "#7C3AED")); all.setGravity(Gravity.CENTER);
        all.setPadding(dp(12), dp(13), dp(12), dp(13));
        all.setOnClickListener(v -> { closeNotifPanel(); openUrl("https://mochila.cubava.cu/#/notificaciones"); });
        notifPanel.addView(all);
    }
    class MaxHeightScrollView extends ScrollView {
        int maxHeight = Integer.MAX_VALUE;
        MaxHeightScrollView(Context c) { super(c); }
        void setMaxHeight(int h) { maxHeight = h; }
        @Override protected void onMeasure(int w, int h) {
            h = View.MeasureSpec.makeMeasureSpec(maxHeight, View.MeasureSpec.AT_MOST);
            super.onMeasure(w, h);
        }
    }

    ImageButton iconBtn(int res){
        ImageButton b=new ImageButton(this); b.setImageResource(res); b.setBackgroundColor(Color.TRANSPARENT);
        b.setColorFilter(C("#A78BFA")); b.setScaleType(ImageView.ScaleType.FIT_CENTER);
        b.setPadding(dp(10),dp(10),dp(10),dp(10)); b.setLayoutParams(new LinearLayout.LayoutParams(dp(44), dp(44)));
        return b;
    }
    int alpha(int color, float a){ return Color.argb(Math.round(255 * a), Color.red(color), Color.green(color), Color.blue(color)); }
    // Insignia circular con glifo oscuro (estilo menu lateral web)
    FrameLayout iconTile(int iconRes, String colorHex, int sizeDp, int innerDp){
        FrameLayout box = new FrameLayout(this);
        int col = C(colorHex);
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(alpha(col, 0.16f));
        bg.setCornerRadius(dp(Math.round(sizeDp * 0.30f)));
        bg.setStroke(Math.max(1, dp(1)), alpha(col, 0.42f));
        box.setBackground(bg);
        ImageView img = new ImageView(this); img.setImageResource(iconRes); img.setScaleType(ImageView.ScaleType.FIT_CENTER);
        FrameLayout.LayoutParams lp = new FrameLayout.LayoutParams(dp(innerDp), dp(innerDp)); lp.gravity = Gravity.CENTER;
        box.addView(img, lp);
        box.setLayoutParams(new LinearLayout.LayoutParams(dp(sizeDp), dp(sizeDp)));
        return box;
    }
    // Insignia suave con icono de trazo tintado (estilo header web)
    FrameLayout lineTile(int iconRes, String colorHex, int sizeDp, int innerDp){
        FrameLayout box = new FrameLayout(this);
        int col = C(colorHex);
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(alpha(col, 0.16f));
        bg.setCornerRadius(dp(Math.round(sizeDp * 0.30f)));
        bg.setStroke(Math.max(1, dp(1)), alpha(col, 0.42f));
        box.setBackground(bg);
        ImageView img = new ImageView(this); img.setImageResource(iconRes); img.setScaleType(ImageView.ScaleType.FIT_CENTER);
        img.setColorFilter(col);
        FrameLayout.LayoutParams lp = new FrameLayout.LayoutParams(dp(innerDp), dp(innerDp)); lp.gravity = Gravity.CENTER;
        box.addView(img, lp);
        box.setLayoutParams(new LinearLayout.LayoutParams(dp(sizeDp), dp(sizeDp)));
        return box;
    }
    // Insignia suave con imagen (PNG o vector) a medida, sin tintar o con tinte opcional
    FrameLayout imageTile(int iconRes, String colorHex, int sizeDp, int innerW, int innerH, int tintColor){
        FrameLayout box = new FrameLayout(this);
        int col = C(colorHex);
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(alpha(col, 0.16f));
        bg.setCornerRadius(dp(Math.round(sizeDp * 0.30f)));
        bg.setStroke(Math.max(1, dp(1)), alpha(col, 0.42f));
        box.setBackground(bg);
        ImageView img = new ImageView(this); img.setImageResource(iconRes); img.setScaleType(ImageView.ScaleType.FIT_CENTER);
        if (tintColor != 0) img.setColorFilter(tintColor);
        FrameLayout.LayoutParams lp = new FrameLayout.LayoutParams(dp(innerW), dp(innerH)); lp.gravity = Gravity.CENTER;
        box.addView(img, lp);
        box.setLayoutParams(new LinearLayout.LayoutParams(dp(sizeDp), dp(sizeDp)));
        return box;
    }
    // Insignia como los iconos del menu: circulo de color con glifo centrado
    FrameLayout glyphTile(int iconRes, String colorHex, int sizeDp, int circleDp, int glyphW, int glyphH, int tintColor){
        FrameLayout box = new FrameLayout(this);
        int col = C(colorHex);
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(alpha(col, 0.16f));
        bg.setCornerRadius(dp(Math.round(sizeDp * 0.30f)));
        bg.setStroke(Math.max(1, dp(1)), alpha(col, 0.42f));
        box.setBackground(bg);
        FrameLayout circle = new FrameLayout(this);
        GradientDrawable cbg = new GradientDrawable(); cbg.setShape(GradientDrawable.OVAL); cbg.setColor(col);
        circle.setBackground(cbg);
        ImageView img = new ImageView(this); img.setImageResource(iconRes); img.setScaleType(ImageView.ScaleType.FIT_CENTER);
        img.setColorFilter(tintColor);
        FrameLayout.LayoutParams glp = new FrameLayout.LayoutParams(dp(glyphW), dp(glyphH)); glp.gravity = Gravity.CENTER;
        circle.addView(img, glp);
        FrameLayout.LayoutParams clp = new FrameLayout.LayoutParams(dp(circleDp), dp(circleDp)); clp.gravity = Gravity.CENTER;
        box.addView(circle, clp);
        box.setLayoutParams(new LinearLayout.LayoutParams(dp(sizeDp), dp(sizeDp)));
        return box;
    }

    // Los gestos se observan en dispatchTouchEvent para recibir el toque aunque el ScrollView o un boton lo consuman.
    @Override public boolean dispatchTouchEvent(MotionEvent ev) {
        int action = ev.getActionMasked();
        if (swallowing) {
            if (action == MotionEvent.ACTION_UP || action == MotionEvent.ACTION_CANCEL) swallowing = false;
            return true;
        }
        if (handleTouch(ev)) return true;
        return super.dispatchTouchEvent(ev);
    }
    boolean handleTouch(MotionEvent ev) {
        if (showingSplash) return false;
        switch (ev.getActionMasked()) {
            case MotionEvent.ACTION_DOWN:
                downX = ev.getX(); downY = ev.getY(); tracking = true; return false;
            case MotionEvent.ACTION_MOVE:
                if (!tracking) return false;
                float dx = ev.getX() - downX; float dy = ev.getY() - downY;
                if (Math.abs(dx) > dp(56) && Math.abs(dx) > Math.abs(dy) * 1.4f) {
                    tracking = false; swallowing = true;
                    // cancela la pulsacion en curso en los hijos (botones, filas)
                    MotionEvent cancel = MotionEvent.obtain(ev); cancel.setAction(MotionEvent.ACTION_CANCEL);
                    super.dispatchTouchEvent(cancel); cancel.recycle();
                    boolean anyOpen = leftDrawer.getVisibility()==View.VISIBLE || rightDrawer.getVisibility()==View.VISIBLE;
                    if (anyOpen) { closeDrawers(); return true; }
                    if (dx > 0) openLeft(); else openRight();
                    return true;
                }
                return false;
            case MotionEvent.ACTION_UP:
            case MotionEvent.ACTION_CANCEL:
                tracking = false; return false;
        }
        return false;
    }
    @Override public void onBackPressed() {
        if (notifOpen) { closeNotifPanel(); return; }
        if (leftDrawer.getVisibility()==View.VISIBLE || rightDrawer.getVisibility()==View.VISIBLE) { closeDrawers(); return; }
        if (screen == Screen.LOGIN || screen == Screen.SERVICES) { screen = Screen.LAUNCHER; render(); return; }
        super.onBackPressed();
    }
    void buildLeftDrawer() {
        leftDrawer.removeAllViews();
        ScrollView sv = new ScrollView(this);
        sv.setFillViewport(true);
        sv.setVerticalScrollBarEnabled(false);
        LinearLayout ll = new LinearLayout(this); ll.setOrientation(LinearLayout.VERTICAL);
        sv.addView(ll, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        leftDrawer.addView(sv, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        LinearLayout brandRow = new LinearLayout(this); brandRow.setOrientation(LinearLayout.HORIZONTAL); brandRow.setGravity(Gravity.CENTER_VERTICAL);
        ImageView brandIcon = new ImageView(this); brandIcon.setImageResource(R.mipmap.ic_launcher); brandIcon.setScaleType(ImageView.ScaleType.FIT_CENTER);
        LinearLayout.LayoutParams bLp = new LinearLayout.LayoutParams(dp(44), dp(44)); bLp.rightMargin = dp(12); brandIcon.setLayoutParams(bLp);
        LinearLayout brandCol = new LinearLayout(this); brandCol.setOrientation(LinearLayout.VERTICAL);
        TextView brand = new TextView(this); brand.setText("Mochila"); brand.setTextSize(24); brand.setTypeface(Typeface.DEFAULT_BOLD); brand.setTextColor(primary());
        TextView sub = new TextView(this); sub.setText("…para la familia"); sub.setTextColor(C("#FDE68A")); sub.setTextSize(13);
        brandCol.addView(brand); brandCol.addView(sub);
        brandRow.addView(brandIcon); brandRow.addView(brandCol);
        brandRow.setOnClickListener(v -> openUrl(MOCHILA_WEB_URL));
        brandRow.setContentDescription("Mochila · ir a mochila.cubava.cu");
        ll.addView(brandRow);
        ll.addView(space(14));
        addDrawerHeading(ll, "EXPLORAR");
        addDrawerItem(ll, "Inicio", Screen.LAUNCHER, R.drawable.nav_inicio, "#a78bfa");
        addDrawerItem(ll, "Radio", Screen.RADIO, R.drawable.nav_radio, "#fb7185");
        addDrawerItem(ll, "Televisión", Screen.TV, R.drawable.nav_tv, "#60a5fa");
        addDrawerItem(ll, "Música", Screen.MUSIC, R.drawable.nav_musica, "#22d3ee");
        addDrawerItem(ll, "Películas y Series", Screen.VIDEO, R.drawable.nav_peliculas, "#f472b6");
        addDrawerItem(ll, "Documentos", Screen.DOCS, R.drawable.nav_documentos, "#34d399");
        addDrawerItem(ll, "Mochila Offline", Screen.OFFLINE, R.drawable.nav_offline, "#fb923c");
        addDrawerItem(ll, "Mis descargas", Screen.BASKET, R.drawable.nav_cesta, "#fbbf24");
        ll.addView(space(10));
        addServicesDropdown(ll);
        ll.addView(space(8));
        addSocialDropdown(ll);
    }
    void addDropdownHeader(LinearLayout parent, String title, boolean open, View.OnClickListener onToggle) {
        LinearLayout head = new LinearLayout(this); head.setOrientation(LinearLayout.HORIZONTAL); head.setGravity(Gravity.CENTER_VERTICAL);
        head.setPadding(dp(10), dp(8), dp(10), dp(8));
        GradientDrawable bg = round(C(dark ? "#241F33" : "#F3F0FF"), 12);
        bg.setStroke(Math.max(1, dp(1)), alpha(C("#a78bfa"), 0.35f));
        head.setBackground(bg);
        TextView t = new TextView(this); t.setText(title); t.setTextSize(15); t.setTypeface(Typeface.DEFAULT_BOLD); t.setTextColor(text()); t.setPadding(dp(4), 0, 0, 0);
        head.addView(t, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
        TextView arrow = new TextView(this); arrow.setText(open ? "▾" : "▸"); arrow.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); arrow.setTextSize(18); arrow.setPadding(dp(6), 0, 0, 0);
        head.addView(arrow);
        head.setOnClickListener(onToggle);
        parent.addView(head, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
    }
    void addServicesDropdown(LinearLayout parent) {
        addDropdownHeader(parent, "Servicios Joven Club", servicesMenuOpen, v -> {
            servicesMenuOpen = !servicesMenuOpen;
            buildLeftDrawer();
            if (servicesMenuOpen) scrollLeftDrawerToBottom();
        });
        if (servicesMenuOpen) {
            parent.addView(space(4));
            addServiceMenuItem(parent, "EcuRed", R.drawable.ecured_logo, "#60a5fa", 20, 24, 0, false, v -> { closeDrawers(); openUrl(ECURED_URL); });
            addServiceMenuItem(parent, "Ludox", R.drawable.a_jugar, "#22d3ee", 22, 15, C(dark ? "#67E8F9" : "#0E7490"), false, v -> { closeDrawers(); openUrl(LUDOX_URL); });
            addServiceMenuItem(parent, "Servicios", R.drawable.servicios, "#a78bfa", 24, 10, C(dark ? "#C4B5FD" : "#7C3AED"), true, v -> { screen = Screen.SERVICES; closeDrawers(); render(); });
        }
    }
    void addSocialDropdown(LinearLayout parent) {
        addDropdownHeader(parent, "Nuestras Redes Sociales", socialMenuOpen, v -> {
            socialMenuOpen = !socialMenuOpen;
            buildLeftDrawer();
            if (socialMenuOpen) scrollLeftDrawerToBottom();
        });
        if (socialMenuOpen) {
            parent.addView(space(4));
            addServiceMenuItem(parent, "Facebook", R.drawable.facebook, "#1877F2", 26, 26, 0, false, v -> { closeDrawers(); openUrl(FACEBOOK_URL); });
            addServiceMenuItem(parent, "WhatsApp", R.drawable.whatsapp_glyph, "#25D366", 24, 24, C(dark ? "#86EFAC" : "#15803D"), false, v -> { closeDrawers(); openUrl(WHATSAPP_URL); });
            addServiceMenuItem(parent, "Joven Club", R.drawable.logo_jc, "#fb923c", 28, 12, C(dark ? "#FDBA74" : "#EA580C"), false, v -> { closeDrawers(); openUrl(JOVENCLUB_URL); });
        }
    }
    void scrollLeftDrawerToBottom() {
        leftDrawer.post(() -> { if (leftDrawer.getChildCount() == 0) return; View c = leftDrawer.getChildAt(0); if (c instanceof ScrollView) ((ScrollView) c).fullScroll(View.FOCUS_DOWN); });
    }
    void addServiceMenuItem(LinearLayout drawer, String label, int iconRes, String colorHex, int innerW, int innerH, int tintColor, boolean activeScreen, View.OnClickListener click) {
        boolean active = activeScreen && screen == Screen.SERVICES;
        LinearLayout row = new LinearLayout(this); row.setOrientation(LinearLayout.HORIZONTAL); row.setGravity(Gravity.CENTER_VERTICAL);
        row.setPadding(dp(8), dp(6), dp(8), dp(6));
        if (active) {
            GradientDrawable bg = round(C(dark ? "#3B2D5C" : "#EDE9FE"), 14);
            bg.setStroke(dp(1), alpha(C(colorHex), 0.45f));
            row.setBackground(bg);
        }
        row.addView(imageTile(iconRes, colorHex, 36, innerW, innerH, tintColor));
        TextView t = new TextView(this); t.setText(label); t.setTextSize(16); t.setPadding(dp(12), 0, 0, 0);
        t.setTextColor(active ? C(dark ? "#FFFFFF" : "#2E1065") : text());
        if (active) t.setTypeface(Typeface.DEFAULT_BOLD);
        row.addView(t);
        row.setOnClickListener(click);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.bottomMargin = dp(4);
        drawer.addView(row, lp);
    }
    void addDrawerHeading(LinearLayout drawer, String text) {
        TextView h = new TextView(this); h.setText(text); h.setTextSize(11); h.setTypeface(Typeface.DEFAULT_BOLD);
        h.setLetterSpacing(0.12f); h.setTextColor(muted()); h.setPadding(dp(10), dp(6), dp(10), dp(6));
        drawer.addView(h);
    }
    void addDrawerItem(LinearLayout drawer, String label, final Screen target, int iconRes, String colorHex) {
        boolean active = (target != null && screen == target);
        LinearLayout row = new LinearLayout(this); row.setOrientation(LinearLayout.HORIZONTAL); row.setGravity(Gravity.CENTER_VERTICAL);
        row.setPadding(dp(8), dp(6), dp(8), dp(6));
        if (active) {
            GradientDrawable bg = round(C(dark ? "#3B2D5C" : "#EDE9FE"), 14);
            bg.setStroke(dp(1), alpha(C(colorHex), 0.45f));
            row.setBackground(bg);
        }
        row.addView(iconTile(iconRes, colorHex, 36, 24));
        TextView t = new TextView(this); t.setText(label); t.setTextSize(16); t.setPadding(dp(12), 0, 0, 0);
        t.setTextColor(active ? C(dark ? "#FFFFFF" : "#2E1065") : text());
        if (active) t.setTypeface(Typeface.DEFAULT_BOLD);
        row.addView(t);
        row.setOnClickListener(v -> {
            if (target == null) { closeDrawers(); openAccount(); }
            else { screen = target; closeDrawers(); render(); }
        });
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.bottomMargin = dp(4);
        drawer.addView(row, lp);
    }
    void buildRightDrawer() {
        rightDrawer.removeAllViews();
        TextView h = new TextView(this); h.setText("Panel de control"); h.setTextSize(20); h.setTypeface(Typeface.DEFAULT_BOLD); h.setTextColor(text());
        rightDrawer.addView(h); rightDrawer.addView(space(10));
        if (userEmail != null) {
            LinearLayout userRow = new LinearLayout(this); userRow.setOrientation(LinearLayout.HORIZONTAL); userRow.setGravity(Gravity.CENTER_VERTICAL);
            userRow.setPadding(dp(8), dp(4), dp(8), dp(8));
            userRow.addView(iconTile(R.drawable.nav_user, "#60a5fa", 40, 27));
            LinearLayout userCol = new LinearLayout(this); userCol.setOrientation(LinearLayout.VERTICAL); userCol.setPadding(dp(12), 0, 0, 0);
            TextView un = new TextView(this); un.setText(userName); un.setTextColor(text()); un.setTextSize(15); un.setTypeface(Typeface.DEFAULT_BOLD);
            TextView ue = new TextView(this); ue.setText(userEmail); ue.setTextColor(muted()); ue.setTextSize(12);
            TextView ur = new TextView(this); ur.setText(roleShort()); ur.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); ur.setTextSize(11);
            userCol.addView(un); userCol.addView(ue); userCol.addView(ur);
            userRow.addView(userCol);
            rightDrawer.addView(userRow);
            rightDrawer.addView(space(6));
        }
        addActionItem(rightDrawer, userEmail == null ? "Iniciar sesión" : "Mi cuenta / Perfil", R.drawable.nav_user, "#60a5fa", v -> { closeDrawers(); openAccount(); });
        addActionItem(rightDrawer, "Mis descargas", R.drawable.nav_cesta, "#fbbf24", v -> { screen=Screen.BASKET; closeDrawers(); render(); });
        if (userEmail != null) {
            rightDrawer.addView(space(6));
            addActionItem(rightDrawer, "Cerrar sesión", R.drawable.ic_logout, "#fb7185", v -> { closeDrawers(); logout(); });
        }
    }
    void addActionItem(LinearLayout parent, String label, int iconRes, String colorHex, View.OnClickListener click) {
        LinearLayout row = new LinearLayout(this); row.setOrientation(LinearLayout.HORIZONTAL); row.setGravity(Gravity.CENTER_VERTICAL);
        row.setPadding(dp(8), dp(6), dp(8), dp(6));
        boolean line = (iconRes == R.drawable.ic_auto || iconRes == R.drawable.ic_theme_sun || iconRes == R.drawable.ic_theme_moon || iconRes == R.drawable.ic_user || iconRes == R.drawable.ic_logout);
        row.addView(line ? lineTile(iconRes, colorHex, 34, 20) : iconTile(iconRes, colorHex, 34, 22));
        TextView t = new TextView(this); t.setText(label); t.setTextSize(15); t.setPadding(dp(12), 0, 0, 0); t.setTextColor(text());
        row.addView(t);
        row.setOnClickListener(click);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.bottomMargin = dp(4);
        parent.addView(row, lp);
    }
    View space(int h){ View v=new View(this); v.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(h))); return v; }

    void openLeft(){ closeNotifPanel(); rightDrawer.setVisibility(View.GONE); leftDrawer.setVisibility(View.VISIBLE); scrim.setVisibility(View.VISIBLE); buildLeftDrawer(); if (servicesMenuOpen || socialMenuOpen) scrollLeftDrawerToBottom(); leftDrawer.bringToFront(); scrim.bringToFront(); leftDrawer.bringToFront(); }
    void openRight(){ closeNotifPanel(); leftDrawer.setVisibility(View.GONE); rightDrawer.setVisibility(View.VISIBLE); scrim.setVisibility(View.VISIBLE); buildRightDrawer(); rightDrawer.bringToFront(); /* scrim under drawer */ scrim.bringToFront(); rightDrawer.bringToFront(); }
    void closeDrawers(){ leftDrawer.setVisibility(View.GONE); rightDrawer.setVisibility(View.GONE); scrim.setVisibility(View.GONE); }

    void showSplash() {
        showingSplash = true;
        content.removeAllViews();
        if (topBar != null) topBar.setVisibility(View.GONE);
        if (divider != null) divider.setVisibility(View.GONE);
        boolean light = !dark;
        FrameLayout root = new FrameLayout(this);
        root.setBackground(new GradientDrawable(GradientDrawable.Orientation.TL_BR, light
            ? new int[]{ C("#FFFFFF"), C("#F5F3FF"), C("#E7E1FF") }
            : new int[]{ C("#14111F"), C("#1B1730"), C("#251D40") }));

        LinearLayout col = new LinearLayout(this); col.setOrientation(LinearLayout.VERTICAL); col.setGravity(Gravity.CENTER);
        col.setPadding(dp(28), dp(36), dp(28), dp(36));

        // La marca (anillos + icono + nombre) abre la web de Mochila al tocarla
        LinearLayout brand = new LinearLayout(this); brand.setOrientation(LinearLayout.VERTICAL); brand.setGravity(Gravity.CENTER);
        brand.setOnClickListener(v -> openUrl(MOCHILA_WEB_URL));
        brand.setContentDescription("Mochila · ir a mochila.cubava.cu");

        FrameLayout ringsBox = new FrameLayout(this);
        FrameLayout.LayoutParams rpRings = new FrameLayout.LayoutParams(dp(178), dp(178)); rpRings.gravity = Gravity.CENTER;
        ringsBox.addView(new SplashRings(this), rpRings);
        FrameLayout iconBox = new FrameLayout(this);
        GradientDrawable ibg = new GradientDrawable(); ibg.setCornerRadius(dp(23));
        ibg.setColor(C("#221B38"));
        ibg.setStroke(dp(1), alpha(C("#A78BFA"), 0.40f));
        iconBox.setBackground(ibg);
        iconBox.setElevation(dp(12));
        ImageView logo = new ImageView(this); logo.setImageResource(R.drawable.logo_mochila); logo.setScaleType(ImageView.ScaleType.FIT_CENTER);
        FrameLayout.LayoutParams lpLogo = new FrameLayout.LayoutParams(dp(58), dp(58)); lpLogo.gravity = Gravity.CENTER;
        iconBox.addView(logo, lpLogo);
        FrameLayout.LayoutParams lpIcon = new FrameLayout.LayoutParams(dp(98), dp(98)); lpIcon.gravity = Gravity.CENTER;
        ringsBox.addView(iconBox, lpIcon);
        brand.addView(ringsBox);
        brand.addView(space(22));

        TextView name = new TextView(this); name.setText("mochila"); name.setTextSize(40); name.setTypeface(Typeface.DEFAULT_BOLD);
        name.setTextColor(C(light ? "#16122B" : "#F5F3FF")); name.setGravity(Gravity.CENTER);
        brand.addView(name);

        final TextView tag = new TextView(this); tag.setText("…para la familia"); tag.setTextSize(17); tag.setTypeface(Typeface.DEFAULT_BOLD);
        tag.setGravity(Gravity.CENTER); tag.setPadding(0, dp(2), 0, 0); tag.setTextColor(C("#7C3AED"));
        tag.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        tag.post(() -> {
            float tw = tag.getPaint().measureText("…para la familia");
            if (tw <= 0) tw = dp(190);
            tag.getPaint().setShader(new LinearGradient(0, 0, tw, 0,
                new int[]{ C("#7C3AED"), C("#DB2777"), C("#F59E0B") }, null, Shader.TileMode.CLAMP));
            tag.invalidate();
        });
        brand.addView(tag);

        col.addView(brand);
        col.addView(space(36));
        col.addView(new SplashBar(this), new LinearLayout.LayoutParams(dp(176), dp(6)));
        TextView loading = new TextView(this); loading.setText("Cargando…"); loading.setTextSize(13);
        loading.setTextColor(muted()); loading.setGravity(Gravity.CENTER); loading.setLetterSpacing(0.14f);
        loading.setPadding(0, dp(13), 0, 0);
        col.addView(loading);

        FrameLayout.LayoutParams colLp = new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        colLp.gravity = Gravity.CENTER;
        root.addView(col, colLp);
        content.addView(root, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        new Handler().postDelayed(() -> {
            showingSplash=false;
            if (topBar != null) topBar.setVisibility(View.VISIBLE);
            if (divider != null) divider.setVisibility(View.VISIBLE);
            screen=Screen.LAUNCHER; render();
        }, 2100);
    }

    // Anillos de carga animados (rosa/violeta) que rodean el icono del splash
    class SplashRings extends View {
        final Paint arc = new Paint(Paint.ANTI_ALIAS_FLAG);
        final Paint dotP = new Paint(Paint.ANTI_ALIAS_FLAG);
        final Paint track = new Paint(Paint.ANTI_ALIAS_FLAG);
        ValueAnimator anim; float phase = 0f;
        SplashRings(Context c) {
            super(c);
            arc.setStyle(Paint.Style.STROKE); arc.setStrokeCap(Paint.Cap.ROUND);
            track.setStyle(Paint.Style.STROKE); track.setColor(alpha(C("#7C3AED"), 0.13f));
            dotP.setStyle(Paint.Style.FILL);
            anim = ValueAnimator.ofFloat(0f, 360f);
            anim.setDuration(2400); anim.setRepeatCount(ValueAnimator.INFINITE); anim.setInterpolator(new LinearInterpolator());
            anim.addUpdateListener(a -> { phase = (Float) a.getAnimatedValue(); invalidate(); });
            anim.start();
        }
        @Override protected void onDetachedFromWindow() { if (anim != null) anim.cancel(); super.onDetachedFromWindow(); }
        void dotAt(Canvas canvas, float cx, float cy, float r, float deg, float rad) {
            double a = Math.toRadians(deg);
            canvas.drawCircle(cx + (float) (r * Math.cos(a)), cy + (float) (r * Math.sin(a)), rad, dotP);
        }
        @Override protected void onDraw(Canvas canvas) {
            float d = getResources().getDisplayMetrics().density;
            float cx = getWidth() / 2f, cy = getHeight() / 2f;
            float sw = 3.2f * d;
            arc.setStrokeWidth(sw); track.setStrokeWidth(sw);
            float r = Math.min(getWidth(), getHeight()) / 2f - sw - 2.5f * d;
            RectF oval = new RectF(cx - r, cy - r, cx + r, cy + r);
            canvas.drawCircle(cx, cy, r, track);
            arc.setColor(C("#EC4899"));
            canvas.drawArc(oval, phase, 105, false, arc);
            arc.setColor(C("#7C3AED"));
            float a2 = -phase * 1.25f + 200f;
            canvas.drawArc(oval, a2, 75, false, arc);
            dotP.setColor(C("#EC4899")); dotAt(canvas, cx, cy, r, phase, 4.4f * d);
            dotP.setColor(C("#F472B6")); dotAt(canvas, cx, cy, r, phase + 105, 3.2f * d);
            dotP.setColor(C("#7C3AED")); dotAt(canvas, cx, cy, r, a2 + 75, 4.4f * d);
        }
    }

    // Barra de carga fina e indeterminada del splash
    class SplashBar extends View {
        final Paint p = new Paint(Paint.ANTI_ALIAS_FLAG);
        ValueAnimator anim; float phase = 0f;
        SplashBar(Context c) {
            super(c);
            p.setStyle(Paint.Style.FILL);
            anim = ValueAnimator.ofFloat(0f, 1f);
            anim.setDuration(1250); anim.setRepeatCount(ValueAnimator.INFINITE); anim.setInterpolator(new LinearInterpolator());
            anim.addUpdateListener(a -> { phase = (Float) a.getAnimatedValue(); invalidate(); });
            anim.start();
        }
        @Override protected void onDetachedFromWindow() { if (anim != null) anim.cancel(); super.onDetachedFromWindow(); }
        @Override protected void onDraw(Canvas canvas) {
            float h = getHeight(), w = getWidth(), rad = h / 2f;
            p.setColor(alpha(C("#7C3AED"), 0.16f));
            canvas.drawRoundRect(new RectF(0, 0, w, h), rad, rad, p);
            float seg = w * 0.36f;
            float x = phase * (w + seg) - seg;
            p.setColor(C("#7C3AED"));
            canvas.drawRoundRect(new RectF(x, 0, x + seg, h), rad, rad, p);
        }
    }
    void render() {
        applyTheme();
        content.removeAllViews();
        titleView.setText(titleFor(screen));
        View v;
        switch (screen) {
            case RADIO: v = renderRadio(); break;
            case TV: v = renderTv(); break;
            case MUSIC: v = renderMusic(); break;
            case VIDEO: v = renderVideo(); break;
            case DOCS: v = renderDocs(); break;
            case OFFLINE: v = renderOffline(); break;
            case BASKET: v = renderBasket(); break;
            case SERVICES: v = renderServices(); break;
            case LOGIN: v = renderLogin(); break;
            case LAUNCHER:
            default: v = renderLauncher(); break;
        }
        int h = (screen == Screen.LAUNCHER) ? ViewGroup.LayoutParams.MATCH_PARENT : ViewGroup.LayoutParams.WRAP_CONTENT;
        content.addView(v, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, h));
    }
    String titleFor(Screen s){
        switch(s){ case RADIO: return "Radio"; case TV: return "Televisión"; case MUSIC: return "Música"; case VIDEO: return "Películas y Series"; case DOCS: return "Documentos"; case OFFLINE: return "Mochila Offline"; case BASKET: return "Mis descargas"; case SERVICES: return "Servicios"; case LOGIN: return "Iniciar sesión"; default: return "Inicio"; }
    }

    View renderLauncher() {
        LinearLayout rootL = new LinearLayout(this); rootL.setOrientation(LinearLayout.VERTICAL); rootL.setPadding(dp(18),dp(18),dp(18),dp(24));
        LinearLayout header = new LinearLayout(this); header.setOrientation(LinearLayout.HORIZONTAL); header.setGravity(Gravity.CENTER_VERTICAL);
        ImageView appIcon = new ImageView(this); appIcon.setImageResource(R.mipmap.ic_launcher); appIcon.setScaleType(ImageView.ScaleType.FIT_CENTER);
        LinearLayout.LayoutParams aLp = new LinearLayout.LayoutParams(dp(52), dp(52)); aLp.rightMargin = dp(12); appIcon.setLayoutParams(aLp);
        LinearLayout titleCol = new LinearLayout(this); titleCol.setOrientation(LinearLayout.VERTICAL);
        TextView name = new TextView(this); name.setText("Mochila"); name.setTextSize(30); name.setTypeface(Typeface.DEFAULT_BOLD); name.setTextColor(text());
        TextView tag = new TextView(this); tag.setText("…para la familia"); tag.setTextColor(primary()); tag.setTextSize(14); tag.setTypeface(Typeface.DEFAULT_BOLD);
        titleCol.addView(name); titleCol.addView(tag);
        header.addView(appIcon); header.addView(titleCol);
        header.setOnClickListener(v -> openUrl(MOCHILA_WEB_URL));
        header.setContentDescription("Mochila · ir a mochila.cubava.cu");
        rootL.addView(header); rootL.addView(space(16));
        GridLayout grid = new GridLayout(this); grid.setColumnCount(3);
        addLauncherIcon(grid, "Radio", Screen.RADIO);
        addLauncherIcon(grid, "TV", Screen.TV);
        addLauncherIcon(grid, "Música", Screen.MUSIC);
        addLauncherIcon(grid, "Video", Screen.VIDEO);
        addLauncherIcon(grid, "Documentos", Screen.DOCS);
        addLauncherIcon(grid, "Mochila Offline", Screen.OFFLINE);
        addLauncherIcon(grid, "Mis descargas", Screen.BASKET);
        addExternalLauncherIcon(grid, "EcuRed", imageTile(R.drawable.ecured_logo, "#a78bfa", 76, 52, 60, 0), v -> openUrl(ECURED_URL));
        addExternalLauncherIcon(grid, "Ludox", glyphTile(R.drawable.a_jugar, "#22d3ee", 76, 58, 38, 26, C("#083344")), v -> openUrl(LUDOX_URL));
        addExternalLauncherIcon(grid, "Servicios", glyphTile(R.drawable.servicios, "#a78bfa", 76, 58, 42, 17, C("#2E1065")), v -> { screen = Screen.SERVICES; render(); });
        addExternalLauncherIcon(grid, "Facebook", imageTile(R.drawable.facebook, "#1877F2", 76, 58, 58, 0), v -> openUrl(FACEBOOK_URL));
        addExternalLauncherIcon(grid, "WhatsApp", glyphTile(R.drawable.whatsapp_glyph, "#25D366", 76, 58, 42, 42, C("#052E16")), v -> openUrl(WHATSAPP_URL));
        rootL.addView(grid);
        LinearLayout jcRow = new LinearLayout(this); jcRow.setOrientation(LinearLayout.VERTICAL); jcRow.setGravity(Gravity.CENTER);
        jcRow.setPadding(0, dp(2), 0, dp(8));
        ImageView jcLogo = new ImageView(this); jcLogo.setImageResource(R.drawable.logo_jc); jcLogo.setScaleType(ImageView.ScaleType.FIT_CENTER);
        jcLogo.setColorFilter(C(dark ? "#A78BFA" : "#7C3AED"));
        jcLogo.setContentDescription("Joven Club");
        jcRow.addView(jcLogo, new LinearLayout.LayoutParams(dp(148), dp(63)));
        jcRow.setOnClickListener(v -> openUrl(JOVENCLUB_URL));
        rootL.addView(jcRow);
        TextView hint = new TextView(this); hint.setText("Desliza → para menú  |  ← para panel de control"); hint.setTextColor(muted()); hint.setTextSize(12); hint.setGravity(Gravity.CENTER);
        rootL.addView(hint);
        rootL.addView(new View(this), new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));
        TextView footer = new TextView(this); footer.setText("Desarrollado por Yesterman Duboys para JovenClub.");
        footer.setTextColor(muted()); footer.setTextSize(12); footer.setGravity(Gravity.CENTER);
        footer.setPadding(0, dp(14), 0, dp(6));
        rootL.addView(footer);
        return rootL;
    }
    void addLauncherIcon(GridLayout grid, String label, final Screen target) {
        LinearLayout item = new LinearLayout(this); item.setOrientation(LinearLayout.VERTICAL); item.setGravity(Gravity.CENTER_HORIZONTAL);
        GridLayout.LayoutParams lp = new GridLayout.LayoutParams(); lp.width = 0; lp.columnSpec = GridLayout.spec(GridLayout.UNDEFINED, 1f); lp.bottomMargin = dp(14); lp.leftMargin=dp(6); lp.rightMargin=dp(6);
        item.setLayoutParams(lp);
        int res = R.drawable.nav_inicio; String color = "#a78bfa";
        switch (target) {
            case RADIO: res = R.drawable.nav_radio; color = "#fb7185"; break;
            case TV: res = R.drawable.nav_tv; color = "#60a5fa"; break;
            case MUSIC: res = R.drawable.nav_musica; color = "#22d3ee"; break;
            case VIDEO: res = R.drawable.nav_peliculas; color = "#f472b6"; break;
            case DOCS: res = R.drawable.nav_documentos; color = "#34d399"; break;
            case OFFLINE: res = R.drawable.nav_offline; color = "#fb923c"; break;
            case BASKET: res = R.drawable.nav_cesta; color = "#fbbf24"; break;
            default: break;
        }
        item.addView(iconTile(res, color, 76, 58));
        TextView t = new TextView(this); t.setText(label); t.setTextColor(text()); t.setTextSize(12); t.setGravity(Gravity.CENTER); t.setPadding(0,dp(8),0,0);
        item.addView(t);
        item.setOnClickListener(v -> { screen = target; render(); });
        grid.addView(item);
    }
    void addExternalLauncherIcon(GridLayout grid, String label, View icon, View.OnClickListener click) {
        LinearLayout item = new LinearLayout(this); item.setOrientation(LinearLayout.VERTICAL); item.setGravity(Gravity.CENTER_HORIZONTAL);
        GridLayout.LayoutParams lp = new GridLayout.LayoutParams(); lp.width = 0; lp.columnSpec = GridLayout.spec(GridLayout.UNDEFINED, 1f); lp.bottomMargin = dp(14); lp.leftMargin=dp(6); lp.rightMargin=dp(6);
        item.setLayoutParams(lp);
        item.addView(icon);
        TextView t = new TextView(this); t.setText(label); t.setTextColor(text()); t.setTextSize(12); t.setGravity(Gravity.CENTER); t.setPadding(0,dp(8),0,0);
        item.addView(t);
        item.setOnClickListener(click);
        grid.addView(item);
    }
    // ---------------- SERVICIOS JOVEN CLUB ----------------
    View renderServices() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(14), dp(12), dp(14), dp(24));
        LinearLayout head = new LinearLayout(this); head.setOrientation(LinearLayout.HORIZONTAL); head.setGravity(Gravity.CENTER_VERTICAL);
        head.addView(glyphTile(R.drawable.servicios, "#a78bfa", 56, 42, 30, 12, C("#2E1065")));
        LinearLayout hcol = new LinearLayout(this); hcol.setOrientation(LinearLayout.VERTICAL); hcol.setPadding(dp(12), 0, 0, 0);
        TextView ht = new TextView(this); ht.setText("Servicios Joven Club"); ht.setTextSize(20); ht.setTypeface(Typeface.DEFAULT_BOLD); ht.setTextColor(text());
        TextView hs = new TextView(this); hs.setText(services.size() + " servicios · toca una tarjeta para ver el servicio"); hs.setTextColor(muted()); hs.setTextSize(12);
        hcol.addView(ht); hcol.addView(hs);
        head.addView(hcol);
        l.addView(head); l.addView(space(12));
        for (final Service s : services) {
            LinearLayout c = card();
            LinearLayout top = new LinearLayout(this); top.setOrientation(LinearLayout.HORIZONTAL); top.setGravity(Gravity.CENTER_VERTICAL);
            TextView cat = new TextView(this); cat.setText(s.cat); cat.setTextColor(C(dark ? "#C4B5FD" : "#6D28D9")); cat.setTextSize(11); cat.setTypeface(Typeface.DEFAULT_BOLD);
            TextView aud = new TextView(this); aud.setText("  ·  " + s.audience); aud.setTextColor(muted()); aud.setTextSize(11);
            top.addView(cat); top.addView(aud);
            c.addView(top); c.addView(space(4));
            TextView title = new TextView(this); title.setText(s.title); title.setTextColor(text()); title.setTextSize(15); title.setTypeface(Typeface.DEFAULT_BOLD);
            c.addView(title); c.addView(space(4));
            TextView desc = new TextView(this); desc.setText(s.desc); desc.setTextColor(muted()); desc.setTextSize(13); desc.setLineSpacing(dp(2), 1f);
            c.addView(desc); c.addView(space(8));
            LinearLayout links = new LinearLayout(this); links.setOrientation(LinearLayout.HORIZONTAL); links.setGravity(Gravity.CENTER_VERTICAL);
            TextView ver = new TextView(this); ver.setText("Ver servicio ›"); ver.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); ver.setTextSize(12); ver.setTypeface(Typeface.DEFAULT_BOLD);
            links.addView(ver, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f));
            TextView sol = new TextView(this); sol.setText("Solicitar ›"); sol.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); sol.setTextSize(12); sol.setTypeface(Typeface.DEFAULT_BOLD); sol.setPadding(dp(10), dp(4), dp(4), dp(4));
            sol.setOnClickListener(v -> openUrl(s.go));
            links.addView(sol);
            c.addView(links);
            c.setOnClickListener(v -> openUrl(s.url));
            l.addView(c); l.addView(space(10));
        }
        TextView web = new TextView(this); web.setText("Ver todos los servicios en jovenclub.cu"); web.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); web.setTextSize(12); web.setTypeface(Typeface.DEFAULT_BOLD); web.setGravity(Gravity.CENTER); web.setPadding(0, dp(8), 0, dp(6));
        web.setOnClickListener(v -> openUrl(SERVICES_URL));
        l.addView(web);
        return l;
    }
    // ---------------- RADIO ----------------
    View renderRadio() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(14),dp(10),dp(14),dp(20));
        LinearLayout card = card();
        Station cur = stations.get(radioIndex);
        TextView live = new TextView(this); live.setText(radioPlaying?"● EN VIVO":"RADIO"); live.setTextColor(radioPlaying?C("#EF4444"):muted()); live.setTypeface(Typeface.DEFAULT_BOLD); live.setGravity(Gravity.CENTER);
        TextView name = new TextView(this); name.setText(cur.name); name.setTextSize(24); name.setTypeface(Typeface.DEFAULT_BOLD); name.setTextColor(text()); name.setGravity(Gravity.CENTER);
        TextView desc = new TextView(this); desc.setText(cur.desc); desc.setTextColor(muted()); desc.setGravity(Gravity.CENTER);
        card.addView(live); card.addView(name); card.addView(desc); card.addView(space(10));
        LinearLayout controls = new LinearLayout(this); controls.setOrientation(LinearLayout.HORIZONTAL); controls.setGravity(Gravity.CENTER);
        controls.addView(smallBtn("Anterior", v -> { playRadio(radioIndex-1); }));
        controls.addView(smallBtn(radioLoading?"..." : (radioPlaying?"Pausar":"Play"), v -> { toggleRadio(); }));
        controls.addView(smallBtn("Siguiente", v -> { playRadio(radioIndex+1); }));
        boolean fav = favorites.contains(cur.id);
        controls.addView(smallBtn(fav?"♥ Fav":"♡ Fav", v -> { toggleFav(cur.id); render(); }));
        card.addView(controls);
        if (radioError != null) { TextView err = new TextView(this); err.setText(radioError); err.setTextColor(C("#EF4444")); err.setGravity(Gravity.CENTER); card.addView(err); }
        l.addView(card); l.addView(space(12));
        TextView h = new TextView(this); h.setText("Emisoras (favoritos primero)"); h.setTextSize(18); h.setTypeface(Typeface.DEFAULT_BOLD); h.setTextColor(text());
        l.addView(h); l.addView(space(8));
        List<Station> ordered = new ArrayList<Station>(stations);
        Collections.sort(ordered, (a,b) -> {
            int fa = favorites.contains(a.id)?0:1; int fb = favorites.contains(b.id)?0:1;
            if (fa!=fb) return fa-fb; return a.name.toLowerCase().compareTo(b.name.toLowerCase());
        });
        for (final Station st : ordered) {
            LinearLayout row = cardRow(st.id.equals(cur.id));
            LinearLayout col = new LinearLayout(this); col.setOrientation(LinearLayout.VERTICAL);
            LinearLayout.LayoutParams cLp = new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f);
            TextView n = new TextView(this); n.setText(st.name); n.setTextColor(text()); n.setTypeface(Typeface.DEFAULT_BOLD);
            TextView d = new TextView(this); d.setText(st.desc); d.setTextColor(muted()); d.setTextSize(12); d.setMaxLines(1);
            col.addView(n); col.addView(d);
            row.addView(col, cLp);
            TextView heart = new TextView(this); heart.setText(favorites.contains(st.id)?"♥":"♡"); heart.setTextSize(20); heart.setTextColor(favorites.contains(st.id)?C("#EF4444"):muted()); heart.setPadding(dp(10),dp(6),dp(4),dp(6));
            heart.setOnClickListener(v -> { toggleFav(st.id); render(); });
            row.addView(heart);
            row.setOnClickListener(v -> { int idx=indexOfStation(st.id); if(idx>=0) playRadio(idx); });
            l.addView(row); l.addView(space(8));
        }
        return l;
    }
    int indexOfStation(String id){ for(int i=0;i<stations.size();i++) if(stations.get(i).id.equals(id)) return i; return -1; }
    void toggleFav(String id){ if(favorites.contains(id)) favorites.remove(id); else favorites.add(id); }
    void ensureRadioPlayer(){ if(radioPlayer==null){ radioPlayer=new MediaPlayer(); radioPlayer.setAudioAttributes(new AudioAttributes.Builder().setContentType(AudioAttributes.CONTENT_TYPE_MUSIC).setUsage(AudioAttributes.USAGE_MEDIA).build()); } }
    void playRadio(int i){ radioIndex = (i + stations.size()) % stations.size(); radioError=null; radioLoading=true; render();
        ensureRadioPlayer();
        try { radioPlayer.reset(); } catch(Exception ignored) {}
        try {
            radioPlayer.setDataSource(this, Uri.parse(stations.get(radioIndex).stream));
            radioPlayer.setOnPreparedListener(mp -> { radioLoading=false; mp.start(); radioPlaying=true; render(); });
            radioPlayer.setOnErrorListener((mp,what,extra) -> { radioLoading=false; radioPlaying=false; radioError="No se pudo conectar."; render(); return true; });
            radioPlayer.prepareAsync();
        } catch(Exception e){ radioLoading=false; radioPlaying=false; radioError="Error al iniciar la emisora."; render(); }
    }
    void toggleRadio(){ if(radioPlaying || radioLoading){ try{ if(radioPlayer!=null) radioPlayer.reset(); }catch(Exception ignored){} radioPlaying=false; radioLoading=false; render(); } else { playRadio(radioIndex); } }
    void releaseRadio(){ try{ if(radioPlayer!=null){ radioPlayer.release(); radioPlayer=null; } }catch(Exception ignored){} }
    // ---------------- TV ----------------
    View renderTv() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(12),dp(10),dp(12),dp(20));
        LinearLayout card = card();
        LinearLayout screenBox = new LinearLayout(this); screenBox.setOrientation(LinearLayout.VERTICAL); screenBox.setGravity(Gravity.CENTER);
        screenBox.setBackgroundColor(Color.BLACK); screenBox.setPadding(dp(16),dp(28),dp(16),dp(28));
        ImageView tvIcon = new ImageView(this); tvIcon.setImageResource(R.drawable.nav_tv); tvIcon.setScaleType(ImageView.ScaleType.FIT_CENTER);
        LinearLayout.LayoutParams tvLp = new LinearLayout.LayoutParams(dp(68), dp(68)); tvLp.gravity = Gravity.CENTER; tvLp.bottomMargin = dp(8);
        TextView chName = new TextView(this); chName.setText(tvChannels.get(videoIndex < 0 ? 0 : 0).name); chName.setTextColor(Color.WHITE); chName.setTextSize(18); chName.setTypeface(Typeface.DEFAULT_BOLD); chName.setGravity(Gravity.CENTER);
        // keep a selected tv index
        screenBox.addView(tvIcon, tvLp); screenBox.addView(chName);
        TextView live = new TextView(this); live.setText("● EN VIVO"); live.setTextColor(C("#F87171")); live.setTypeface(Typeface.DEFAULT_BOLD); live.setGravity(Gravity.CENTER); screenBox.addView(live);
        screenBox.addView(space(10));
        Button open = new Button(this); open.setText("Ver canal"); styleBtn(open);
        screenBox.addView(open);
        card.addView(screenBox);
        TextView desc = new TextView(this); desc.setText(tvChannels.get(tvIndex).desc); desc.setTextColor(muted()); desc.setPadding(dp(12),dp(12),dp(12),dp(12));
        TextView nm = new TextView(this); nm.setText(tvChannels.get(tvIndex).name); nm.setTextColor(text()); nm.setTextSize(18); nm.setTypeface(Typeface.DEFAULT_BOLD); nm.setPadding(dp(12),dp(10),dp(12),dp(0));
        card.addView(nm); card.addView(desc);
        l.addView(card); l.addView(space(12));
        // wire up current selection
        chName.setText(tvChannels.get(tvIndex).name);
        open.setOnClickListener(v -> openUrl(tvChannels.get(tvIndex).url));
        TextView h = new TextView(this); h.setText("Canales"); h.setTextSize(18); h.setTypeface(Typeface.DEFAULT_BOLD); h.setTextColor(text());
        l.addView(h); l.addView(space(8));
        for (int i=0;i<tvChannels.size();i++) {
            final int idx=i; final TvCh ch = tvChannels.get(i);
            LinearLayout row = cardRow(idx==tvIndex);
            TextView num = new TextView(this); num.setText(String.valueOf(i+1)); num.setTextColor(primary()); num.setTypeface(Typeface.DEFAULT_BOLD); num.setPadding(0,0,dp(12),0);
            LinearLayout col = new LinearLayout(this); col.setOrientation(LinearLayout.VERTICAL); LinearLayout.LayoutParams cLp=new LinearLayout.LayoutParams(0,ViewGroup.LayoutParams.WRAP_CONTENT,1f);
            TextView n = new TextView(this); n.setText(ch.name); n.setTextColor(text()); n.setTypeface(Typeface.DEFAULT_BOLD);
            TextView d = new TextView(this); d.setText(ch.desc); d.setTextColor(muted()); d.setTextSize(12); d.setMaxLines(1);
            col.addView(n); col.addView(d);
            TextView tag = new TextView(this); tag.setText("EN VIVO"); tag.setTextColor(C("#EF4444")); tag.setTextSize(10); tag.setTypeface(Typeface.DEFAULT_BOLD);
            row.addView(num); row.addView(col,cLp); row.addView(tag);
            row.setOnClickListener(v -> { tvIndex=idx; render(); });
            l.addView(row); l.addView(space(8));
        }
        return l;
    }
    int tvIndex = 0;
    void openUrl(String url){ try { startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url))); } catch(Exception e){ Toast.makeText(this,"No se pudo abrir el enlace",Toast.LENGTH_SHORT).show(); } }

    // ---------------- MUSIC ----------------
    View renderMusic() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(16),dp(10),dp(16),dp(20));
        LinearLayout card = card();
        FrameLayout mIcon = iconTile(R.drawable.nav_musica, "#22d3ee", 88, 68);
        LinearLayout.LayoutParams mLp = new LinearLayout.LayoutParams(dp(88), dp(88)); mLp.gravity = Gravity.CENTER;
        TextView label = new TextView(this); label.setText("Reproductor de música"); label.setTextColor(muted()); label.setGravity(Gravity.CENTER);
        TextView name = new TextView(this); name.setText(musicNames[musicIndex]); name.setTextSize(22); name.setTypeface(Typeface.DEFAULT_BOLD); name.setTextColor(text()); name.setGravity(Gravity.CENTER);
        card.addView(mIcon, mLp); card.addView(label); card.addView(name); card.addView(space(10));
        LinearLayout controls = new LinearLayout(this); controls.setGravity(Gravity.CENTER); controls.setOrientation(LinearLayout.HORIZONTAL);
        controls.addView(smallBtn("Anterior", v -> playMusic(musicIndex-1)));
        controls.addView(smallBtn(musicPlaying?"Pausar":"Play", v -> toggleMusic()));
        controls.addView(smallBtn("Siguiente", v -> playMusic(musicIndex+1)));
        card.addView(controls);
        l.addView(card); l.addView(space(14));
        TextView h = new TextView(this); h.setText("Lista de reproducción"); h.setTypeface(Typeface.DEFAULT_BOLD); h.setTextColor(text()); h.setTextSize(16); l.addView(h); l.addView(space(8));
        for(int i=0;i<musicNames.length;i++){ final int idx=i; LinearLayout row=cardRow(idx==musicIndex);
            TextView n=new TextView(this); n.setText((i+1)+".  "+musicNames[i]); n.setTextColor(text()); row.addView(n); row.setOnClickListener(v -> playMusic(idx)); l.addView(row); l.addView(space(8)); }
        return l;
    }
    void ensureMusicPlayer(){ if(musicPlayer==null){ musicPlayer=new MediaPlayer(); musicPlayer.setAudioAttributes(new AudioAttributes.Builder().setContentType(AudioAttributes.CONTENT_TYPE_MUSIC).setUsage(AudioAttributes.USAGE_MEDIA).build()); } }
    void playMusic(int i){ musicIndex=(i+musicNames.length)%musicNames.length; ensureMusicPlayer(); try{ musicPlayer.reset(); musicPlayer.setDataSource(this, Uri.parse(SAMPLE_AUDIO)); musicPlayer.setOnPreparedListener(mp -> { mp.start(); musicPlaying=true; render(); }); musicPlayer.prepareAsync(); }catch(Exception e){ Toast.makeText(this,"No se pudo reproducir",Toast.LENGTH_SHORT).show(); } }
    void toggleMusic(){ ensureMusicPlayer(); try{ if(musicPlaying){ musicPlayer.pause(); musicPlaying=false; render(); } else { if(musicPlayer.getDuration()>0){ musicPlayer.start(); musicPlaying=true; render(); } else playMusic(musicIndex); } }catch(Exception e){ playMusic(musicIndex); } }
    void releaseMusic(){ try{ if(musicPlayer!=null){ musicPlayer.release(); musicPlayer=null; } }catch(Exception ignored){} }
    // ---------------- VIDEO ----------------
    View renderVideo() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(12),dp(10),dp(12),dp(20));
        LinearLayout card = card();
        FrameLayout videoFrame = new FrameLayout(this); videoFrame.setBackgroundColor(Color.BLACK);
        videoView = new VideoView(this);
        videoFrame.addView(videoView, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(230)));
        card.addView(videoFrame);
        TextView name = new TextView(this); name.setText(videoNames[videoIndex]); name.setTextColor(text()); name.setTextSize(18); name.setTypeface(Typeface.DEFAULT_BOLD); name.setPadding(dp(12),dp(10),dp(12),dp(2));
        TextView meta = new TextView(this); meta.setText("Películas y series"); meta.setTextColor(muted()); meta.setPadding(dp(12),dp(0),dp(12),dp(12));
        card.addView(name); card.addView(meta);
        l.addView(card); l.addView(space(10));
        LinearLayout controls = new LinearLayout(this); controls.setOrientation(LinearLayout.HORIZONTAL); controls.setGravity(Gravity.CENTER);
        controls.addView(smallBtn("Anterior", v -> { videoIndex=(videoIndex-1+videoNames.length)%videoNames.length; render(); }));
        controls.addView(smallBtn("Play/Pausa", v -> { if(videoView!=null){ if(videoView.isPlaying()) videoView.pause(); else videoView.start(); } }));
        controls.addView(smallBtn("Siguiente", v -> { videoIndex=(videoIndex+1)%videoNames.length; render(); }));
        l.addView(controls); l.addView(space(10));
        TextView h = new TextView(this); h.setText("Lista (Películas y Series)"); h.setTextColor(text()); h.setTypeface(Typeface.DEFAULT_BOLD); h.setTextSize(16); l.addView(h); l.addView(space(8));
        for(int i=0;i<videoNames.length;i++){ final int idx=i; LinearLayout row=cardRow(idx==videoIndex); TextView t=new TextView(this); t.setText("▶  "+videoNames[i]); t.setTextColor(text()); row.addView(t); row.setOnClickListener(v->{ videoIndex=idx; render(); }); l.addView(row); l.addView(space(8)); }
        // start video
        try { videoView.setVideoURI(Uri.parse(SAMPLE_VIDEO)); videoView.setOnPreparedListener(mp -> { mp.setLooping(false); videoView.start(); }); } catch(Exception ignored) {}
        return l;
    }
    // ---------------- DOCS / ESTANQUILLO ----------------
    View renderDocs() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(16),dp(10),dp(16),dp(20));
        TextView h = new TextView(this); h.setText("Estanquillo (Documentos / Libros)"); h.setTextSize(22); h.setTypeface(Typeface.DEFAULT_BOLD); h.setTextColor(text());
        l.addView(h); l.addView(space(10));
        String[][] books = new String[][]{
            {"El Flamboyán Rojo","Juan Carlos Díaz · PDF"},
            {"Casa Vieja","María Lilia García · EPUB"},
            {"Programación Básica","Manuales · PDF"},
            {"Orígenes (audiolibro)","Juan René Betancourt · M4B"}
        };
        for(String[] b : books){
            LinearLayout row = cardRow(false);
            ImageView icon = new ImageView(this); icon.setImageResource(R.drawable.nav_documentos); icon.setScaleType(ImageView.ScaleType.FIT_CENTER);
            LinearLayout.LayoutParams dLp = new LinearLayout.LayoutParams(dp(30), dp(30)); dLp.rightMargin = dp(10); icon.setLayoutParams(dLp);
            LinearLayout col = new LinearLayout(this); col.setOrientation(LinearLayout.VERTICAL);
            TextView t = new TextView(this); t.setText(b[0]); t.setTextColor(text()); t.setTypeface(Typeface.DEFAULT_BOLD);
            TextView m = new TextView(this); m.setText(b[1]); m.setTextColor(muted()); m.setTextSize(12);
            col.addView(t); col.addView(m); row.addView(icon); row.addView(col);
            row.setOnClickListener(v -> Toast.makeText(this, b[0] + " (demo local)", Toast.LENGTH_SHORT).show());
            l.addView(row); l.addView(space(8));
        }
        TextView note = new TextView(this); note.setText("Libros/audiolibros locales del directorio Mochila Offline (Estanquillo)."); note.setTextColor(muted()); note.setTextSize(12);
        l.addView(space(6)); l.addView(note);
        return l;
    }

    // ---------------- OFFLINE ----------------
    View renderOffline() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setPadding(dp(12),dp(10),dp(12),dp(20));
        // breadcrumb / back
        LinearLayout top = new LinearLayout(this); top.setOrientation(LinearLayout.HORIZONTAL); top.setGravity(Gravity.CENTER_VERTICAL);
        if (fsPath.size() > 1) {
            Button back = new Button(this); back.setText("←"); styleBtn(back); back.setOnClickListener(v -> { fsPath.remove(fsPath.size()-1); render(); });
            top.addView(back);
        }
        TextView path = new TextView(this); path.setText(joinPath()); path.setTextColor(text()); path.setTypeface(Typeface.DEFAULT_BOLD); path.setPadding(dp(8),0,0,0);
        top.addView(path); l.addView(top);
        TextView role = new TextView(this); role.setTextColor(muted()); role.setTextSize(12); role.setPadding(dp(8), dp(4), 0, 0);
        if (isWorker()) role.setText("Trabajador JovenClub · puede añadir, modificar y eliminar contenido");
        else if (isClient()) role.setText("Usuario Cliente · solo visualizar y descargar");
        else if (userEmail != null) role.setText("Solo visualizar y descargar");
        else role.setText("Invitado · solo lectura");
        l.addView(role); l.addView(space(10));

        if (isWorker() && fsPath.size() > 1) {
            LinearLayout addBtn = new LinearLayout(this); addBtn.setOrientation(LinearLayout.HORIZONTAL); addBtn.setGravity(Gravity.CENTER);
            GradientDrawable grad = new GradientDrawable(GradientDrawable.Orientation.LEFT_RIGHT, new int[]{C("#6D28D9"), C("#9333EA"), C("#EC4899")});
            grad.setCornerRadius(dp(14));
            addBtn.setBackground(grad);
            addBtn.setPadding(dp(12), dp(11), dp(12), dp(11));
            ImageView plus = new ImageView(this); plus.setImageResource(R.drawable.sumate); plus.setColorFilter(Color.WHITE); plus.setScaleType(ImageView.ScaleType.FIT_CENTER);
            LinearLayout.LayoutParams pLp = new LinearLayout.LayoutParams(dp(26), dp(26)); pLp.rightMargin = dp(10);
            addBtn.addView(plus, pLp);
            TextView label = new TextView(this); label.setText("Añadir Nueva Carpeta o Archivo"); label.setTextColor(Color.WHITE); label.setTextSize(15); label.setTypeface(Typeface.DEFAULT_BOLD);
            addBtn.addView(label);
            addBtn.setOnClickListener(v -> showAddDialog());
            l.addView(addBtn); l.addView(space(12));
        }

        ArrayList<FsNode> items = currentList();
        if (items.isEmpty()) {
            TextView empty = new TextView(this); empty.setText("Carpeta vacía."); empty.setTextColor(muted()); l.addView(empty);
        }
        for (int i=0;i<items.size();i++) {
            final FsNode node = items.get(i);
            final boolean isProtected = (fsPath.size()==1 && ROOT_IMMUTABLE.contains(node.name));
            LinearLayout row = cardRow(false);
            String section = (fsPath.size() > 1) ? fsPath.get(1) : node.name;
            ImageView icon = new ImageView(this);
            icon.setImageResource(node.dir ? folderIconRes(section) : R.drawable.ic_file_default);
            icon.setScaleType(ImageView.ScaleType.FIT_CENTER);
            LinearLayout.LayoutParams iLp = new LinearLayout.LayoutParams(dp(32), dp(32)); iLp.rightMargin = dp(10);
            icon.setLayoutParams(iLp);
            LinearLayout col = new LinearLayout(this); col.setOrientation(LinearLayout.VERTICAL); LinearLayout.LayoutParams cLp=new LinearLayout.LayoutParams(0,ViewGroup.LayoutParams.WRAP_CONTENT,1f);
            TextView n = new TextView(this); n.setText(node.name); n.setTextColor(text()); n.setTypeface(Typeface.DEFAULT_BOLD);
            String meta = node.dir ? (node.children.size()+" elementos" + (isProtected?" · raíz":"")) : (node.size==null||node.size.isEmpty()?"archivo":node.size);
            TextView m = new TextView(this); m.setText(meta); m.setTextColor(muted()); m.setTextSize(12);
            col.addView(n); col.addView(m);
            row.addView(icon); row.addView(col, cLp);
            if (!node.dir) {
                TextView dl = new TextView(this); dl.setText("Descargar"); dl.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); dl.setTextSize(12); dl.setTypeface(Typeface.DEFAULT_BOLD); dl.setPadding(dp(8),dp(8),dp(4),dp(8));
                dl.setOnClickListener(v -> downloadFile(node));
                row.addView(dl);
            }
            if (isWorker() && !isProtected) {
                TextView del = new TextView(this); del.setText("Eliminar"); del.setTextColor(C("#EF4444")); del.setTextSize(12); del.setPadding(dp(8),dp(8),dp(4),dp(8));
                del.setOnClickListener(v -> { currentList().remove(node); render(); });
                row.addView(del);
            }
            row.setOnClickListener(v -> { if(node.dir){ fsPath.add(node.name); render(); } else { Toast.makeText(this, "Vista previa: " + node.name, Toast.LENGTH_SHORT).show(); } });
            l.addView(row); l.addView(space(8));
        }
        return l;
    }
    void downloadFile(FsNode node) {
        if (!downloads.contains(node.name)) downloads.add(node.name);
        Toast.makeText(this, "Descargado: " + node.name, Toast.LENGTH_SHORT).show();
    }
    void showAddDialog() {
        if (!isWorker() || fsPath.size() <= 1) return;
        String[] opts = new String[]{"Nueva carpeta", "Nuevo archivo"};
        new AlertDialog.Builder(this)
            .setTitle("Añadir Nueva Carpeta o Archivo")
            .setItems(opts, (d, which) -> promptNewName(which == 0))
            .setNegativeButton("Cancelar", null)
            .show();
    }
    void promptNewName(final boolean folder) {
        final EditText input = loginInput(folder ? "Nombre de la carpeta" : "Nombre del archivo (ej. documento.pdf)");
        input.setSingleLine(true);
        LinearLayout wrap = new LinearLayout(this); wrap.setPadding(dp(20), dp(8), dp(20), 0);
        wrap.addView(input, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT));
        new AlertDialog.Builder(this)
            .setTitle(folder ? "Nueva carpeta" : "Nuevo archivo")
            .setView(wrap)
            .setPositiveButton("Añadir", (d, w) -> {
                String name = input.getText().toString().trim();
                if (name.isEmpty()) { Toast.makeText(this, "Escribe un nombre.", Toast.LENGTH_SHORT).show(); return; }
                ArrayList<FsNode> list = currentList();
                for (FsNode n : list) { if (n.name.equalsIgnoreCase(name)) { Toast.makeText(this, "Ya existe un elemento con ese nombre.", Toast.LENGTH_SHORT).show(); return; } }
                list.add(folder ? dir(name) : file(name, "archivo"));
                Toast.makeText(this, (folder ? "Carpeta creada: " : "Archivo añadido: ") + name, Toast.LENGTH_SHORT).show();
                render();
            })
            .setNegativeButton("Cancelar", null)
            .show();
    }
    int folderIconRes(String name) {
        if (name == null) return R.drawable.folder_default;
        switch (name) {
            case "Aplicaciones": return R.drawable.folder_aplicaciones;
            case "De mi terruño": return R.drawable.folder_terruno;
            case "Educación para Todos": return R.drawable.folder_educacion;
            case "Estanquillo": return R.drawable.folder_estanquillo;
            case "Ludox": return R.drawable.folder_ludox;
            case "Me Dicen Cuba": return R.drawable.folder_me_dicen_cuba;
            case "Somos el Mundo": return R.drawable.folder_somos_el_mundo;
            case "Utilisimo": return R.drawable.folder_utilisimo;
            default: return R.drawable.folder_default;
        }
    }
    String joinPath(){ StringBuilder sb=new StringBuilder(); for(int i=0;i<fsPath.size();i++){ if(i>0) sb.append(" / "); sb.append(fsPath.get(i)); } return sb.toString(); }
    ArrayList<FsNode> currentList(){
        ArrayList<FsNode> list = offlineTree;
        for(int i=1;i<fsPath.size();i++){ String seg=fsPath.get(i); FsNode found=null; for(FsNode n:list){ if(n.dir && n.name.equals(seg)){ found=n; break; } } if(found==null) return new ArrayList<FsNode>(); list=found.children; }
        return list;
    }

    // ---------------- LOGIN (estilo web /login) ----------------
    EditText loginInput(String hint) {
        EditText e = new EditText(this);
        e.setHint(hint); e.setHintTextColor(muted()); e.setTextColor(text()); e.setTextSize(15); e.setSingleLine(true);
        GradientDrawable bg = new GradientDrawable();
        bg.setColor(C(dark ? "#23232D" : "#F8F7FC"));
        bg.setCornerRadius(dp(10));
        bg.setStroke(Math.max(1, dp(1)), C(dark ? "#3A3A48" : "#D1D5DB"));
        e.setBackground(bg);
        e.setPadding(dp(14), dp(12), dp(14), dp(12));
        return e;
    }
    void addDemoAccount(LinearLayout parent, final String email, final String name, final EditText emailField, final EditText passField) {
        LinearLayout row = new LinearLayout(this); row.setOrientation(LinearLayout.HORIZONTAL); row.setGravity(Gravity.CENTER_VERTICAL);
        row.setPadding(0, dp(5), 0, dp(5));
        TextView dot = new TextView(this); dot.setText("•  "); dot.setTextColor(muted()); dot.setTextSize(12);
        TextView t = new TextView(this); t.setText(email + " — " + name); t.setTextColor(muted()); t.setTextSize(12);
        LinearLayout.LayoutParams tLp = new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f);
        row.addView(dot); row.addView(t, tLp);
        row.setOnClickListener(v -> {
            loginEmail = email; loginPass = "demo1234";
            emailField.setText(email); passField.setText("demo1234");
        });
        parent.addView(row);
    }
    String displayNameFromEmail(String email) {
        String local = email.contains("@") ? email.substring(0, email.indexOf('@')) : email;
        local = local.replace('.', ' ').replace('_', ' ').replace('-', ' ').trim();
        StringBuilder sb = new StringBuilder();
        for (String part : local.split("\\s+")) {
            if (part.isEmpty()) continue;
            if (sb.length() > 0) sb.append(' ');
            sb.append(Character.toUpperCase(part.charAt(0))).append(part.substring(1));
        }
        return sb.length() == 0 ? "Usuario" : sb.toString();
    }
    View renderLogin() {
        LinearLayout page = new LinearLayout(this); page.setOrientation(LinearLayout.VERTICAL);
        page.setPadding(dp(14), dp(22), dp(14), dp(24));
        LinearLayout cardL = new LinearLayout(this); cardL.setOrientation(LinearLayout.VERTICAL);
        GradientDrawable cardBg = new GradientDrawable();
        cardBg.setColor(C(dark ? "#1A1A24" : "#FFFFFF")); cardBg.setCornerRadius(dp(20));
        cardBg.setStroke(Math.max(1, dp(1)), C(dark ? "#2E2E3A" : "#E5E7EB"));
        cardL.setBackground(cardBg); cardL.setPadding(dp(22), dp(26), dp(22), dp(24));

        TextView title = new TextView(this); title.setText("Inicia sesión"); title.setTextSize(26); title.setTypeface(Typeface.DEFAULT_BOLD); title.setTextColor(text());
        TextView subtitle = new TextView(this); subtitle.setText("Entra para guardar favoritos, historial y playlists."); subtitle.setTextColor(muted()); subtitle.setTextSize(14);
        cardL.addView(title); cardL.addView(space(6)); cardL.addView(subtitle); cardL.addView(space(22));

        TextView emailLabel = new TextView(this); emailLabel.setText("Correo electrónico"); emailLabel.setTextColor(muted()); emailLabel.setTextSize(13); emailLabel.setTypeface(Typeface.DEFAULT_BOLD);
        final EditText emailField = loginInput("tucorreo@ejemplo.cu");
        emailField.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_EMAIL_ADDRESS);
        if (!loginEmail.isEmpty()) emailField.setText(loginEmail);
        emailField.addTextChangedListener(new TextWatcher() {
            public void beforeTextChanged(CharSequence s, int a, int b, int c) {}
            public void onTextChanged(CharSequence s, int a, int b, int c) { loginEmail = s.toString(); }
            public void afterTextChanged(Editable s) {}
        });
        cardL.addView(emailLabel); cardL.addView(space(6)); cardL.addView(emailField); cardL.addView(space(16));

        TextView passLabel = new TextView(this); passLabel.setText("Contraseña"); passLabel.setTextColor(muted()); passLabel.setTextSize(13); passLabel.setTypeface(Typeface.DEFAULT_BOLD);
        final EditText passField = loginInput("••••••••");
        passField.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        if (!loginPass.isEmpty()) passField.setText(loginPass);
        passField.addTextChangedListener(new TextWatcher() {
            public void beforeTextChanged(CharSequence s, int a, int b, int c) {}
            public void onTextChanged(CharSequence s, int a, int b, int c) { loginPass = s.toString(); }
            public void afterTextChanged(Editable s) {}
        });
        cardL.addView(passLabel); cardL.addView(space(6)); cardL.addView(passField); cardL.addView(space(6));

        TextView forgot = new TextView(this); forgot.setText("¿Olvidaste tu contraseña?"); forgot.setTextSize(13);
        forgot.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); forgot.setPadding(0, dp(6), 0, dp(8));
        forgot.setOnClickListener(v -> openUrl("https://chesterdch.github.io/Mochila/#/recuperar-contrasena"));
        cardL.addView(forgot);

        final TextView error = new TextView(this); error.setTextColor(C("#EF4444")); error.setTextSize(13); error.setVisibility(View.GONE); error.setPadding(0, dp(2), 0, dp(4));
        cardL.addView(error);

        TextView submit = new TextView(this); submit.setText("Entrar"); submit.setTextColor(Color.WHITE); submit.setTextSize(16); submit.setTypeface(Typeface.DEFAULT_BOLD); submit.setGravity(Gravity.CENTER);
        GradientDrawable grad = new GradientDrawable(GradientDrawable.Orientation.LEFT_RIGHT, new int[]{C("#6D28D9"), C("#9333EA"), C("#EC4899")});
        grad.setCornerRadius(dp(14));
        submit.setBackground(grad); submit.setPadding(0, dp(15), 0, dp(15));
        submit.setOnClickListener(v -> {
            String em = emailField.getText().toString().trim();
            String pw = passField.getText().toString();
            if (em.isEmpty() || pw.isEmpty()) { error.setText("Escribe tu correo y contraseña."); error.setVisibility(View.VISIBLE); return; }
            String lower = em.toLowerCase();
            String name;
            if (lower.equals(WORKER_EMAIL)) name = "Trabajador JovenClub";
            else if (lower.equals(CLIENT_EMAIL)) name = "Usuario Cliente";
            else name = displayNameFromEmail(em);
            userName = name; userEmail = em;
            getSharedPreferences("mochila", MODE_PRIVATE).edit().putString("user_name", name).putString("user_email", em).apply();
            Toast.makeText(this, "Sesión iniciada como " + name, Toast.LENGTH_SHORT).show();
            loginEmail = ""; loginPass = "";
            screen = Screen.LAUNCHER;
            buildLeftDrawer(); buildRightDrawer(); render();
        });
        cardL.addView(submit); cardL.addView(space(16));

        LinearLayout switchRow = new LinearLayout(this); switchRow.setOrientation(LinearLayout.HORIZONTAL); switchRow.setGravity(Gravity.CENTER);
        TextView noAcc = new TextView(this); noAcc.setText("¿No tienes cuenta? "); noAcc.setTextColor(muted()); noAcc.setTextSize(14);
        TextView reg = new TextView(this); reg.setText("Regístrate"); reg.setTextColor(C(dark ? "#A78BFA" : "#7C3AED")); reg.setTextSize(14); reg.setTypeface(Typeface.DEFAULT_BOLD);
        reg.setOnClickListener(v -> openUrl("https://chesterdch.github.io/Mochila/#/registro"));
        switchRow.addView(noAcc); switchRow.addView(reg);
        cardL.addView(switchRow); cardL.addView(space(18));

        View line = new View(this); line.setBackgroundColor(C(dark ? "#2E2E3A" : "#E5E7EB"));
        cardL.addView(line, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(1)));
        cardL.addView(space(14));

        TextView demoTitle = new TextView(this); demoTitle.setText("Cuentas demo (modo mock, cualquier contraseña):"); demoTitle.setTextColor(muted()); demoTitle.setTextSize(12);
        cardL.addView(demoTitle); cardL.addView(space(2));
        addDemoAccount(cardL, WORKER_EMAIL, "Trabajador JovenClub", emailField, passField);
        addDemoAccount(cardL, CLIENT_EMAIL, "Usuario Cliente", emailField, passField);

        page.addView(cardL);
        return page;
    }

    // ---------------- BASKET ----------------
    View renderBasket() {
        LinearLayout l = new LinearLayout(this); l.setOrientation(LinearLayout.VERTICAL); l.setGravity(Gravity.CENTER); l.setPadding(dp(24),dp(60),dp(24),dp(60));
        FrameLayout icon = iconTile(R.drawable.nav_cesta, "#fbbf24", 104, 82);
        LinearLayout.LayoutParams bLp = new LinearLayout.LayoutParams(dp(104), dp(104)); bLp.gravity = Gravity.CENTER;
        TextView h = new TextView(this); h.setText("Mis descargas"); h.setTextColor(text()); h.setTextSize(24); h.setTypeface(Typeface.DEFAULT_BOLD); h.setGravity(Gravity.CENTER);
        TextView m = new TextView(this); m.setText("Tu cesta de descargas aparecerá aquí."); m.setTextColor(muted()); m.setGravity(Gravity.CENTER);
        l.addView(icon, bLp); l.addView(space(12)); l.addView(h); l.addView(space(8)); l.addView(m);
        if (!downloads.isEmpty()) {
            l.addView(space(14));
            TextView dlTitle = new TextView(this); dlTitle.setText("Descargas recientes"); dlTitle.setTextColor(text()); dlTitle.setTextSize(14); dlTitle.setTypeface(Typeface.DEFAULT_BOLD); dlTitle.setGravity(Gravity.CENTER);
            l.addView(dlTitle); l.addView(space(4));
            for (String name : downloads) {
                TextView d = new TextView(this); d.setText("• " + name); d.setTextColor(muted()); d.setTextSize(13); d.setGravity(Gravity.CENTER);
                l.addView(d);
            }
        }
        return l;
    }
    // ---------------- helpers / ui ----------------
    LinearLayout card(){ LinearLayout c=new LinearLayout(this); c.setOrientation(LinearLayout.VERTICAL); c.setBackground(round(surface(), 18)); c.setPadding(dp(14),dp(14),dp(14),dp(14)); return c; }
    LinearLayout cardRow(boolean active){ LinearLayout r=new LinearLayout(this); r.setOrientation(LinearLayout.HORIZONTAL); r.setGravity(Gravity.CENTER_VERTICAL); r.setBackground(round(active?C(dark?"#3B2D5C":"#EDE9FE"):surface(), 14)); r.setPadding(dp(14),dp(12),dp(14),dp(12)); return r; }
    Button smallBtn(String text, View.OnClickListener click){ Button b=new Button(this); b.setText(text); b.setAllCaps(false); b.setTextSize(12); styleBtn(b); LinearLayout.LayoutParams lp=new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT); lp.leftMargin=dp(4); lp.rightMargin=dp(4); b.setLayoutParams(lp); b.setOnClickListener(click); return b; }
    void styleBtn(Button b){ b.setBackground(round(primary(), 12)); b.setTextColor(Color.WHITE); b.setPadding(dp(10),dp(8),dp(10),dp(8)); b.setMinWidth(0); b.setMinimumWidth(0); b.setMinimumHeight(0); }

    boolean isWorker() { return userEmail != null && userEmail.equalsIgnoreCase(WORKER_EMAIL); }
    boolean isClient() { return userEmail != null && userEmail.equalsIgnoreCase(CLIENT_EMAIL); }
    String roleShort() {
        if (isWorker()) return "Trabajador · puede añadir y eliminar";
        if (isClient()) return "Cliente · solo visualizar y descargar";
        return userEmail != null ? "Solo visualizar y descargar" : "";
    }
    void openAccount() {
        if (userEmail == null) {
            closeDrawers();
            screen = Screen.LOGIN;
            render();
        } else {
            showProfile();
        }
    }
    void logout() {
        userName = null; userEmail = null; loginEmail = ""; loginPass = "";
        getSharedPreferences("mochila", MODE_PRIVATE).edit().remove("user_name").remove("user_email").apply();
        Toast.makeText(this, "Sesión cerrada", Toast.LENGTH_SHORT).show();
        buildLeftDrawer(); buildRightDrawer(); render();
    }
    void showProfile() {
        if (userEmail == null) { openAccount(); return; }
        String perm = isWorker()
            ? "Trabajador JovenClub\nPuede añadir, modificar y subir contenido a Mochila Offline (y eliminarlo)."
            : "Solo puede visualizar y descargar contenido.";
        new AlertDialog.Builder(this)
            .setTitle("Mi cuenta")
            .setMessage(userName + "\n" + userEmail + "\n\n" + perm)
            .setPositiveButton("Cerrar sesión", (d,w) -> logout())
            .setNegativeButton("Cerrar", null)
            .show();
    }

    ArrayList<FsNode> defaultOfflineTree() {
        ArrayList<FsNode> root = new ArrayList<FsNode>();
        FsNode apps = dir("Aplicaciones"); apps.children.add(file("Reproductor Mochila 2.1.apk","12 MB")); apps.children.add(file("Lodox Retro Arcade.apk","48 MB")); root.add(apps);
        FsNode terr = dir("De mi terruño"); FsNode vcampo = dir("Voces del Campo - Parranda y Son"); vcampo.children.add(file("01 - La Cuajada.mp3","7.8 MB")); vcampo.children.add(file("02 - Parranda Vieja.mp3","8.1 MB")); terr.children.add(vcampo); root.add(terr);
        FsNode edu = dir("Educación para Todos"); edu.children.add(file("Matemática Secundaria - Lección 1.mp4","184 MB")); edu.children.add(file("Programación Básica.pdf","4.3 MB")); root.add(edu);
        FsNode est = dir("Estanquillo"); FsNode libros = dir("Libros"); libros.children.add(file("Juan Carlos Díaz - El Flamboyán Rojo.pdf","3.8 MB")); FsNode audio = dir("Audiolibros"); audio.children.add(file("Orígenes.m4b","42 MB")); est.children.add(libros); est.children.add(audio); root.add(est);
        FsNode ludox = dir("Ludox"); ludox.children.add(file("Lodox Kart.apk","52 MB")); root.add(ludox);
        FsNode mdc = dir("Me Dicen Cuba"); FsNode novelas = dir("Novelas Finalizadas"); novelas.children.add(file("La Rosa de Pantaleón EP01.mp4","210 MB")); mdc.children.add(novelas); root.add(mdc);
        root.add(dir("Somos el Mundo"));
        FsNode util = dir("Utilisimo"); util.children.add(file("Herramientas Mochila.zip","24.8 MB")); root.add(util);
        return root;
    }
    FsNode dir(String n){ return new FsNode(n,true,""); }
    FsNode file(String n,String s){ return new FsNode(n,false,s); }
}
