import * as comunidadService from "../../services/comunidad";
import EmojiPicker from 'vue3-emoji-picker'
import 'vue3-emoji-picker/css'
import * as usuarioService from "../../services/usuario";
import Swal from 'sweetalert2';

export default {
    components: {
        EmojiPicker
    },
    data() {
        return {
            detallePublicacion: '',
            selectedImage: null,
            imageFile: null,
            pixelesDesplazados: 0,
            indexComentario: 0,
            selectedPosted: null,
            datosLogin: null,
            publiSeleccionada: null,
            indexpubliSeleccionada: null,
            publicacionEditar: null,
            detallePublicacionEditar: '',
            selectedImageEditar: null,
            imageFileEditar: null,
            intervalId: null,
            item: null,
            idParametro: null,
            responderActivo: false,
            comentarioSeleccionado: null,
            tipoeditarComentario: null,
            idPublicacionEditarComentario: null,
            comentarioDesdeModal: false,
            padreComentarioResponder: 0,
            comentarioResponder: null,
        }
    },
    mounted() {
        this.idParametro = this.$route.params.id;
        this.verificarLogin();
        window.addEventListener("scroll", this.actualizarPixelesDesplazados);
        this.misDatos();
        this.intervalId = setInterval(this.listarPublicaciones2, 60000);
    },
    beforeDestroy() {
        clearInterval(this.intervalId);
        window.removeEventListener("scroll", this.actualizarPixelesDesplazados);
    },
    methods: {
        misDatos: async function () {
            await usuarioService.misDatos().then(respuesta => {
                this.datosLogin = respuesta.data;
                this.listarPublicacionPorID();
            });
        },
        async verificarLogin(){
            var navigate = this.$router;
            await usuarioService.verificarLogin().then(respuesta => {
                if(respuesta.data == 0){
                    navigate.push({ name: 'paginaBusqueda'})
                }
            });
        }, 
        async listarPublicacionPorID() {
            await comunidadService.listarPublicacionPorID(this.idParametro).then(respuesta => {
                this.item = respuesta.data;
            });
        },
        onSelectEmoji(emoji) {
            var valorExistente = $("#inputComentario" + this.indexComentario).val();
            var nuevoValor = valorExistente + " " + emoji.i;
            $("#inputComentario" + this.indexComentario).val(nuevoValor);
        },
        mostrarEmojis(index) {
            this.indexComentario = index;
            var miDiv = $("#EmojiPicker" + index);
            if (miDiv.css("display") === "none") {
                miDiv.css("display", "block");
            } else {
                miDiv.css("display", "none");
            }
        },
        setIdPublicacion(id, index) {
            this.selectedPosted = id;
            this.indexComentario = index;
        },
        async guardarComentario() {
            if(this.responderActivo == false){
                var comentarioTexto = $("#inputComentario" + this.indexComentario).val();
                var datos = {
                    comentarioTexto: comentarioTexto,
                    idPost: this.selectedPosted
                }

                if (comentarioTexto != "") {
                    await comunidadService.registrarComentarioPost(datos).then(respuesta => {
                        var respuesta_ok = respuesta.data;
                        if (respuesta_ok[1] == 1) {
                            $("#inputComentario" + this.indexComentario).val("");
                            var miDiv = $("#EmojiPicker" + this.indexComentario);
                            if (miDiv.css("display") === "block") {
                                miDiv.css("display", "none");
                            }
                            toastr.success(respuesta_ok[0]);
                            this.listarPublicacionPorID();
                        } else {
                            toastr.error(respuesta_ok[0]);
                        }
                    });
                } else {
                    toastr.warning("¡No ha escrito nada en la caja de comentarios");
                }
            }else{
                var comentarioTexto = $("#inputComentario" + this.indexComentario).val();
                var datos = {
                    comentarioTexto: comentarioTexto,
                    idComentario: this.comentarioResponder._id.$oid,
                    idPublicacion: this.padreComentarioResponder
                }

                if (comentarioTexto != "") {
                    await comunidadService.registrarRespuestaComentarioPost(datos).then(respuesta => {
                        var respuesta_ok = respuesta.data;
                        if (respuesta_ok[1] == 1) {
                            $("#inputComentario" + this.indexComentario).val("");
                            var miDiv = $("#EmojiPicker" + this.indexComentario);
                            if (miDiv.css("display") === "block") {
                                miDiv.css("display", "none");
                            }
                            toastr.success(respuesta_ok[0]);
                            this.infoPost();
                            this.responderActivo = false;
                        } else {
                            toastr.error(respuesta_ok[0]);
                        }
                    });
                } else {
                    toastr.warning("¡No ha escrito nada en la caja de comentarios");
                }
            }
        },
        async eliminarRespuestaComentarioPregunta(id_publicacion, id_comentario) {
            Swal.fire({
                title: '¿Estas seguro?',
                text: "¡No podrás revertir esto!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '¡Sí, borrar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.eliminarRespuestaComentario(id_publicacion, id_comentario);
                }
            })
        },
        async eliminarRespuestaComentario(id_publicacion, id_comentario) {
            await comunidadService.eliminarRespuestaComentario(id_publicacion, id_comentario).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    toastr.success(respuesta_ok[0]);
                    this.listarPublicacionPorID();
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        verModalEditar(item){
            this.publicacionEditar = item;
            this.detallePublicacionEditar = item.detalle;

            if(item.imagen != "" ){
                this.selectedImageEditar = "/imagenes_comunidad/"+item.imagen;

                const rutaArchivo = item.imagen;

                fetch('/imagenes_comunidad/' + rutaArchivo)
                .then(response => response.blob())
                .then(blob => {
                    const archivo = new File([blob], item.imagen, { type: 'image/png' });
                    return archivo;
                })
                .then(archivo => {
                    this.imageFileEditar = archivo;
                })
                .catch(error => {
                    // el aviso del error lo muestra http_services.js
                });

            }
        },
        openFileInputPublicacionEditar() {
            this.$refs.fileInputPublicacionEditar.click();
        },
        handleFileChangePublicacionEditar(event) {
            const file = event.target.files[0];
            this.imageFileEditar = event.target.files[0];
            if (file) {
                this.selectedImageEditar = URL.createObjectURL(file);
            }
        },
        eliminarImagenPublicacionEditar() {
            this.selectedImageEditar = null;
            this.imageFileEditar = null;
        },
        async editarPublicacion() {
            const formData = new FormData();
            formData.append('id_publicacion', this.publicacionEditar._id.$oid);
            formData.append('detalle', this.detallePublicacionEditar);
            formData.append('imagen', this.imageFileEditar);

            if (this.detallePublicacionEditar != "") {
                const response = await comunidadService.editarPublicacion(formData);
                const respuesta_ok = response.data;
                if (respuesta_ok[1] === 1) {
                    toastr.success(respuesta_ok[0]);
                    this.listarPublicacionPorID();
                } else {
                    toastr.error(respuesta_ok[0]);
                }

                this.detallePublicacion = '';
                this.selectedImage = null;
                this.imageFile = null;
                $("#modalEditarPublicacion").modal('hide');
            } else {
                toastr.error('¡El campo detalle de la publicación es obligatorio!');
            }
        },
        eliminarPostPreguntar(id) {
            Swal.fire({
                title: '¿Estas seguro de eliminar esta publicación?',
                text: "¡No podrás revertir esto!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '¡Sí, borrar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.EliminarPost(id);
                }
            })
        },
        ocultarDivMegusta(index){
            var div = document.getElementById('divmegusta'+index);
            div.style.display = 'none';
        },
        async EliminarPost(id_publicacion){
            await comunidadService.EliminarPost(id_publicacion).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    toastr.success(respuesta_ok[0]);
                    this.listarPublicacionPorID();
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        async meGustaPost(id_publicacion){
            var datos = {
                id_usuario: this.datosLogin._id.$oid,
                id_publicacion: id_publicacion
            }
            await comunidadService.meGustaPost(datos).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    this.listarPublicacionPorID();
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        async likeComentario(id_publicacion, id_comentario){
            var datos = {
                id_publicacion: id_publicacion,
                id_comentario: id_comentario
            }

            await comunidadService.meGustaComentario(datos).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    comunidadService.infoPost(id_publicacion).then(respuesta => {
                        this.item = respuesta.data;
                    });
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        setIdPublicacionRespuesta(id_publicacion ,item) {
            this.responderActivo = true;
            this.comentarioResponder = item;
            this.padreComentarioResponder = id_publicacion;
        },
        verRespuestas(id){
            $("#"+id).toggle();
        },
        async infoPost(){
            await comunidadService.infoPost(this.selectedPosted).then(respuesta => {
                this.item = respuesta.data;
            });
        },
        eliminarRespuestaPreguntar(id_publicacion, id_comentario){
            Swal.fire({
                title: '¿Estas seguro de eliminar esta respuesta?',
                text: "¡No podrás revertir esto!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '¡Sí, borrar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.eliminarRespuesta(id_publicacion, id_comentario);
                }
            })
        },
        async eliminarRespuesta(id_publicacion, id_comentario) {
            await comunidadService.eliminarRespuesta(id_comentario).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    toastr.success(respuesta_ok[0]);
                    comunidadService.infoPost(id_publicacion).then(respuesta => {
                        this.item = respuesta.data;
                    });
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        verModalEditarComentario(id_publicacion, item, tipo){
            this.tipoeditarComentario = tipo;
            this.comentarioSeleccionado = item;
            this.idPublicacionEditarComentario = id_publicacion;
        },
        async guardarEdicionRespuesta(){
            var comentarioTexto = $("#inputComentario001").val();
            var datos = {
                comentarioTexto: comentarioTexto,
                idComentario: this.comentarioSeleccionado._id.$oid
            }

            if (comentarioTexto != "") {
                await comunidadService.editarRespuestaComentario(datos).then(respuesta => {
                    var respuesta_ok = respuesta.data;
                    if (respuesta_ok[1] == 1) {
                        $("#inputComentario001").val("");
                        var miDiv = $("#EmojiPicker001");
                        if (miDiv.css("display") === "block") {
                            miDiv.css("display", "none");
                        }
                        toastr.success(respuesta_ok[0]);
                        comunidadService.infoPost(this.idPublicacionEditarComentario).then(respuesta => {
                            this.item = respuesta.data;
                        });

                        $("#modalEditarComentarioP").modal('hide');
                        this.tipoeditarComentario = null;
                        this.comentarioSeleccionado = null;
                        this.idPublicacionEditarComentario = null;                        
                    } else {
                        toastr.error(respuesta_ok[0]);
                    }
                });
                
            } else {
                toastr.warning("¡No ha escrito nada en la caja de comentarios");
            }
        },
        async guardarEdicionComentario(){
            var comentarioTexto = $("#inputComentario001").val();
            var datos = {
                comentarioTexto: comentarioTexto,
                idComentario: this.comentarioSeleccionado._id.$oid,
                idPublicacion: this.idPublicacionEditarComentario
            }

            if (comentarioTexto != "") {
                await comunidadService.editarComentario(datos).then(respuesta => {
                    var respuesta_ok = respuesta.data;
                    if (respuesta_ok[1] == 1) {
                        $("#inputComentario001").val("");
                        var miDiv = $("#EmojiPicker001");
                        if (miDiv.css("display") === "block") {
                            miDiv.css("display", "none");
                        }
                        toastr.success(respuesta_ok[0]);
                        comunidadService.infoPost(this.idPublicacionEditarComentario).then(respuesta => {
                            this.item = respuesta.data;
                        });

                        $("#modalEditarComentarioP").modal('hide');
                        this.tipoeditarComentario = null;
                        this.comentarioSeleccionado = null;
                        this.idPublicacionEditarComentario = null;
                        
                    } else {
                        toastr.error(respuesta_ok[0]);
                    }
                });
                
            } else {
                toastr.warning("¡No ha escrito nada en la caja de comentarios");
            }
        }
    }
};
