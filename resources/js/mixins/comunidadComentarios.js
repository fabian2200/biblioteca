import * as comunidadService from "../services/comunidad";
import * as usuarioService from "../services/usuario";
import * as adminService from "../services/admin";
import Swal from "sweetalert2";

export default {
    methods: {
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
                            this.infoPost();
                            this.listarUsuariosComunidad();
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
                            this.cancelarResponder();
                        } else {
                            toastr.error(respuesta_ok[0]);
                        }
                    });
                } else {
                    toastr.warning("¡No ha escrito nada en la caja de comentarios");
                }
            }
        },
        async guardarComentarioModal() {
            if(this.responderActivo == false){
                var comentarioTexto = $("#inputComentario01").val();
                var datos = {
                    comentarioTexto: comentarioTexto,
                    idPost: this.selectedPosted
                }

                if (comentarioTexto != "") {
                    await comunidadService.registrarComentarioPost(datos).then(respuesta => {
                        var respuesta_ok = respuesta.data;
                        if (respuesta_ok[1] == 1) {
                            $("#inputComentario01").val("");
                            var miDiv = $("#EmojiPicker01");
                            if (miDiv.css("display") === "block") {
                                miDiv.css("display", "none");
                            }
                            toastr.success(respuesta_ok[0]);
                            const indiceObjeto = this.datos.findIndex(item => item._id.$oid === this.selectedPosted);
                            comunidadService.infoPost(this.selectedPosted).then(respuesta => {
                                this.datos[indiceObjeto] = respuesta.data;
                                if (this.indexpubliSeleccionada != null) {
                                    this.publiSeleccionada = respuesta.data;
                                }
                            });
                            this.listarUsuariosComunidad();
                        } else {
                            toastr.error(respuesta_ok[0]);
                        }
                    });
                } else {
                    toastr.warning("¡No ha escrito nada en la caja de comentarios");
                }
            }else{
                var comentarioTexto = $("#inputComentario01").val();
                var datos = {
                    comentarioTexto: comentarioTexto,
                    idComentario: this.comentarioResponder._id.$oid,
                    idPublicacion: this.selectedPosted
                }

                if (comentarioTexto != "") {
                    await comunidadService.registrarRespuestaComentarioPost(datos).then(respuesta => {
                        var respuesta_ok = respuesta.data;
                        if (respuesta_ok[1] == 1) {
                            $("#inputComentario01").val("");
                            var miDiv = $("#EmojiPicker01");
                            if (miDiv.css("display") === "block") {
                                miDiv.css("display", "none");
                            }
                            toastr.success(respuesta_ok[0]);
                            const indiceObjeto = this.datos.findIndex(item => item._id.$oid === this.selectedPosted);
                            comunidadService.infoPost(this.selectedPosted).then(respuesta => {
                                this.datos[indiceObjeto] = respuesta.data;
                                if (this.indexpubliSeleccionada != null) {
                                    this.publiSeleccionada = respuesta.data;
                                }
                            });
                            this.cancelarResponderModal();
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
                    const indiceObjeto = this.datos.findIndex(item => item._id.$oid === id_publicacion);
                    comunidadService.infoPost(id_publicacion).then(respuesta => {
                        this.datos[indiceObjeto] = respuesta.data;
                        if (this.indexpubliSeleccionada != null) {
                            this.publiSeleccionada = respuesta.data;
                        }
                    });
                    this.listarUsuariosComunidad();
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        verTodosComentarios(index) {
            this.indexpubliSeleccionada = index;
            this.publiSeleccionada = this.datos[this.indexpubliSeleccionada];
        },
        setIdPublicacionRespuestaModal(id_publicacion ,item){
            if(this.responderActivo != true){
                this.responderActivo = true;
                this.comentarioResponder = item;
                this.padreComentarioResponder = id_publicacion;
                $("#respondiendo_modal_"+this.padreComentarioResponder).toggle();
            }
        },
        setIdPublicacionRespuesta(id_publicacion ,item) {
            if(this.responderActivo != true){
                this.responderActivo = true;
                this.comentarioResponder = item;
                this.padreComentarioResponder = id_publicacion;
                $("#respondiendo_"+this.padreComentarioResponder).toggle();
            }
        },
        verRespuestas(id){
            $("#"+id).toggle();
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
                    const indiceObjeto = this.datos.findIndex(item => item._id.$oid === id_publicacion);
                    comunidadService.infoPost(id_publicacion).then(respuesta => {
                        this.datos[indiceObjeto] = respuesta.data;
                        if (this.indexpubliSeleccionada != null) {
                            this.publiSeleccionada = respuesta.data;
                        }
                    });
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        verModalEditarComentario(id_publicacion, item, tipo, modal){
            this.tipoeditarComentario = tipo;
            this.comentarioSeleccionado = item;
            this.idPublicacionEditarComentario = id_publicacion;
            this.comentarioDesdeModal = modal;

            if(this.comentarioDesdeModal){
                $("#modalPublicacion").modal('hide');
            }
            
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
                        const indiceObjeto = this.datos.findIndex(item => item._id.$oid === this.idPublicacionEditarComentario);
                        comunidadService.infoPost(this.idPublicacionEditarComentario).then(respuesta => {
                            this.datos[indiceObjeto] = respuesta.data;
                            if (this.indexpubliSeleccionada != null) {
                                this.publiSeleccionada = respuesta.data;
                            }
                        });

                        $("#modalEditarComentario").modal('hide');
                        this.tipoeditarComentario = null;
                        this.comentarioSeleccionado = null;
                        this.idPublicacionEditarComentario = null;

                        if(this.comentarioDesdeModal){
                            $("#modalPublicacion").modal('show');
                        }
                        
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
                        const indiceObjeto = this.datos.findIndex(item => item._id.$oid === this.idPublicacionEditarComentario);
                        comunidadService.infoPost(this.idPublicacionEditarComentario).then(respuesta => {
                            this.datos[indiceObjeto] = respuesta.data;
                            if (this.indexpubliSeleccionada != null) {
                                this.publiSeleccionada = respuesta.data;
                            }
                        });

                        $("#modalEditarComentario").modal('hide');
                        this.tipoeditarComentario = null;
                        this.comentarioSeleccionado = null;
                        this.idPublicacionEditarComentario = null;

                        if(this.comentarioDesdeModal){
                            $("#modalPublicacion").modal('show');
                        }
                        
                    } else {
                        toastr.error(respuesta_ok[0]);
                    }
                });
                
            } else {
                toastr.warning("¡No ha escrito nada en la caja de comentarios");
            }
        },
        cancelarResponder(){
            this.responderActivo = false;
            $("#respondiendo_"+this.padreComentarioResponder).toggle();
        },
        cancelarResponderModal(){
            this.responderActivo = false;
            $("#respondiendo_modal_"+this.padreComentarioResponder).toggle();
        }
    }
}
