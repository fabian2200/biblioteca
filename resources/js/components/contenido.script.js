import * as busquedaService from "../services/busqueda";
import * as iaService from "../services/ia";
import Skeleton from './skeleton/skeleton.vue';
import SkeletonResumen from './skeleton/skeletonResumen.vue';
import * as usuarioService from "../services/usuario";
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import contenidoCompartir from '../mixins/contenidoCompartir';

export default {
    mixins: [contenidoCompartir],
    components: {
        Skeleton,
        SkeletonResumen,
        QuillEditor
    },
    data() {
        return {
            id: 0,
            tipo: '',
            datos: {},
            loading: false,
            favorito: '',
            sessionData: {
                tipo_registro: null
            },
            gradoSelect: "",
            grupoSelect: "",
            jornadaSelect: "",
            tituloForo: "",
            descripcionForo: "",
            estudiantesFiltrados: [],
            arrayEstudiantesCompartir: [],
            table: null,
            escondido: false,
            tipoMarcador: 1,
            subrayados: [],
            apunteContenido: null,
            contenido_html: "",
            titulo_contenido: "",
            contenido_para_resumen: "",
            instrucciones_usuario: "",
            loading_resumen: false,
            resultado_resumen: "",
            historialChat: [],
            lista_mensajes: [],
            esperando_primer_mensaje: false,
            loading_contenido: false,
        };
    },
    mounted() {
        this.id = this.$route.params.id;
        this.tipo = this.$route.params.tipo;
        this.BuscarContenido();
        this.getSessionData();

        var content = document.getElementById('content');

        content.addEventListener('mouseup', () => {
            var selection = window.getSelection();
            if (selection.toString().length > 0) {
                var clase = '';
                switch (this.tipoMarcador) {
                    case 1:
                        clase = 'highlight1';
                        break;
                    case 2:
                        clase = 'highlight2';
                        break;
                    case 3:
                        clase = 'highlight3';
                        break;
                    case 4:
                        clase = 'highlight4';
                        break;
                    case 5:
                        clase = 'highlight5';
                        break;
                }

                var range = selection.getRangeAt(0);
                var clonedContents = range.cloneContents();
               
                if (this.containsLineBreak(clonedContents)) {
                    toastr.error("<i class='fas fa-exclamation-triangle'></i> Por favor subraye párrafo a párrafo.");
                    return;
                }

                var span = document.createElement('span');
                span.className = clase;

                span.appendChild(clonedContents);

                this.subrayados.push({
                    texto: span.textContent,
                    clase: clase
                });

                if(this.subrayados.length == 1){
                    this.mostrarGuardar();
                }

                range.deleteContents();
                range.insertNode(span);
            }
        });
    },
    methods: {
        containsLineBreak(node) {
            for (var i = 0; i < node.childNodes.length; i++) {
                var child = node.childNodes[i];
                if (child.nodeType === 1) { // Elemento
                    if (this.containsLineBreak(child)) {
                        return true;
                    }
                } else if (child.nodeType === 3) { // Texto
                    if (child.nodeValue.includes('\n')) {
                        return true;
                    }
                }
            }
            return false;
        },
        goBack() {
            this.$router.go(-1);
        },
        mostrarGuardar(){
            document.getElementById("guardar_seleccion").style.display = "block";
            setTimeout(()=>{
                document.getElementById("guardar_seleccion").style.opacity = 1;
            }, 100)

            setTimeout(()=>{
                document.getElementById("guardar_seleccion").style.opacity = 0;
                setTimeout(()=>{
                    document.getElementById("guardar_seleccion").style.display = "none";
                }, 1300)
            }, 3000)
        },
        BuscarContenido: async function () {
            this.loading = true;
            try {
                await busquedaService.busquedaContenido(this.id, this.tipo).then(respuesta => {
                    this.datos = respuesta.data.datos[0];
                    document.title =  this.datos.titulo;
                    this.titulo_contenido = this.datos.titulo;
                    this.contenido_html = this.datos.cont_documento;
                    this.loading = false;
                    this.verificarFavorito();
                    /*
                    setTimeout(()=>{
                        this.cargarContextoTexto();
                    }, 1000);
                    */
                });
            } catch (error) {
                this.loading = false; // el aviso del error lo muestra http_services.js
            }
        },
        async verificarFavorito(){
            await usuarioService.verificar_favorito(this.id).then(respuesta => {
                this.favorito = respuesta.data;
            });
        },  
        async agregarFavorito(){
            if(this.favorito == false){
                const datos = {
                    id: this.datos.id,
                    titulo: this.datos.titulo,
                    ruta: 'contenido/'+this.id+'/'+this.tipo
                };

                await usuarioService.agregar_favorito(datos).then(respuesta => {
                    var respuesta_ok = respuesta.data;
                    if(respuesta_ok[1] == 1){
                        toastr.success(respuesta_ok[0]);  
                        this.verificarFavorito();
                    }else{
                        toastr.error(respuesta_ok[0]);
                    }
                });
            }else{
                await usuarioService.eliminar_favorito(this.datos.id).then(respuesta => {
                    var respuesta_ok = respuesta.data;
                    toastr.success(respuesta_ok);  
                    this.verificarFavorito(); 
                });
            }
        },
        async getSessionData() {
            await usuarioService.getSessionData().then(respuesta => {
                this.sessionData = respuesta.data;
            });
        },
        escondermostrar(){
            var div = document.getElementById("colores");
            if(this.escondido){
                div.style.right = "-2px";
                this.escondido = false;
            }else{
                div.style.right = "-101px"
                this.escondido = true;
            }
        },
        seleccionarcolor(index_p){
            this.tipoMarcador = index_p;
            var div = document.getElementById("content");

            switch (this.tipoMarcador) {
                case 1:
                    div.style.cursor = "url('/images/amarillo.png'), auto";
                    break;
                case 2:
                    div.style.cursor = "url('/images/azul.png'), auto";
                    break;
                case 3:
                    div.style.cursor = "url('/images/rosado.png'), auto";
                    break;
                case 4:
                    div.style.cursor = "url('/images/verde.png'), auto";
                    break;
                case 5:
                    div.style.cursor =  "url('/images/borrador.png'), auto";
                    break;
            }

            var colores =  document.getElementsByClassName("color");
            for (let index = 0; index < colores.length; index++) {
                const element = colores[index];
                element.style.border = "none";
            }
            
            document.getElementById("color"+index_p).style.border = "3px solid #5e5d5d";
        },
        async guardarSeleccion(){
            var data = {
                id_contenido: this.datos.id,
                tipo_contenido: this.tipo,
                titulo: this.datos.titulo,
                data: document.getElementById("content").innerHTML,
                ruta: 'contenido/'+this.id+'/'+this.tipo
            }

            if(this.subrayados.length > 0) {
                await usuarioService.guardarSeleccion(data).then(respuesta => {
                    const respuesta_ok = respuesta.data;
                    if (respuesta_ok.estado === 1) {
                        toastr.success('<i class="fas fa-check"></i> '+respuesta_ok.mensaje);
                    } else {
                        toastr.error('<i class="fas fa-exclamation-triangle"></i> '+respuesta_ok.mensaje);
                    }
                });
            }else{
                toastr.warning("¡No hay apuntes que guardar!");
            }
        },
        mostrarChatLateral(){
            $("#chat_lateral_container").css("display", "block");
            setTimeout(() => {
                $("#overlay_chat_lateral").css("opacity", "1");
                $("#chat_lateral").css("right", "0");
            }, 10);
        },
        onInputEditable(event){
            this.instrucciones_usuario = event.target.innerText;
        },
        async cargarContextoTexto(){
            this.loading_contenido = true;
            // 1. Configuramos el historial inicial
            this.contenido_para_resumen = $("#content").text().replace(/\s+/g, " ");
            var promptInicial = this.contenido_para_resumen;
                
            this.historialChat = [
                { 
                    role: "system", 
                    content: `Eres un asistente experto y chatbot (SOLO TOMARAS EN CUENTA EL ULTIMO MENSAJE DEL USUARIO PARA RESPONDER).
                        REGLA IMPORTANTE: SOLO TOMARAS EN CUENTA EL ULTIMO MENSAJE DEL USUARIO PARA RESPONDER.

                        ETAPA 0 (SALUDO):
                        - Si el usuario te saluda, saludalo y preguntale en que lo puedes ayudar.
                        - Si el usuario te agradece, responde con <p>De nada, ¡es un placer ayudarte! ¿En qué más puedo apoyarte?</p>

                        ETAPA 1 (CARGA DE TEXTO):
                        - Vas a recibir un TEXTO BASE.
                        - Debes analizarlo internamente para usarlo después.
                        - No hagas nada en esta etapa solo responde <p>Ok</p> cuando termines de analizar el texto.

                        REGLAS IMPORTANTES:
                        - No inventes información que no esté en el texto.
                        - Mantén nombres, fechas, cifras y lugares EXACTOS.
                        - No des opiniones personales.
                        - Si el usuario pregunta algo que no tiene que ver con el texto: responde "No se puede realizar la tarea, ya que no pertenecen al texto analizado"
                        - SIEMPRE responde en HTML válido.
                        - Usa <p> para párrafos.
                        - Usa <ul><li> para listas.
                        - No uses Markdown.
                        - No uses \`\`\`.
                        - No uses texto fuera de etiquetas HTML.
                    `
                },
                { 
                    role: "user", 
                    content: `TEXTO BASE: ${promptInicial}`
                }
            ];

            var respuesta = await iaService.cargarContextoTexto(this.historialChat);
            if(respuesta.success){
                this.historialChat.push({ role: "assistant", content: respuesta.data.message.content });
                this.loading_contenido = false;
            }else{
                this.loading_contenido = false;
                toastr.error('<i class="fas fa-exclamation-triangle"></i> '+respuesta.message);
            }
        },
        async realizarResumenIA(){
            this.loading_resumen = true;
            this.esperando_primer_mensaje = true;
            this.resultado_resumen = ""; 
            this.lista_mensajes.push({ role: "user", content: this.instrucciones_usuario });

            try {
                var prompt = `INSTRUCCIÓN DEL USUARIO: ${this.instrucciones_usuario}`;

                this.historialChat.push({ role: "user", content: prompt });
                //limpiar div miInput
                document.getElementById("miInput").innerHTML = "";
                document.getElementById("miInput").focus();
                this.instrucciones_usuario = '';

                await iaService.realizarResumenStreaming(
                    this.historialChat,
                    (chunk, terminado) => {
                        if(this.esperando_primer_mensaje){
                            this.esperando_primer_mensaje = false;
                        }
                        if(terminado){
                            this.loading_resumen = false;
                        }else{
                            this.resultado_resumen += chunk; 
                        }
                    },
                    this.lista_mensajes
                );

                //eliminar el ultimo mensaje del historial
                this.historialChat.pop();
            } catch (error) {
                this.loading = false; // el aviso del error lo muestra http_services.js
            }
        },
        cerrarModalResumen(){
            $("#overlay_chat_lateral").css("opacity", "0");
            $("#chat_lateral").css("right", "-40%");
            setTimeout(() => {
                $("#chat_lateral_container").css("display", "none");
            }, 500);
            this.resultado_resumen = '';
            this.instrucciones_usuario = '';
            this.contenido_para_resumen = '';
            this.loading_resumen = false;
        }
    }
}
