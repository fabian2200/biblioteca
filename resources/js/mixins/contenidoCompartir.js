import * as busquedaService from "../services/busqueda";
import * as iaService from "../services/ia";
import * as usuarioService from "../services/usuario";
import Swal from "sweetalert2";

export default {
    methods: {
        async filtrarEstudiantes(tipo) {
            if(this.gradoSelect != "" && this.grupoSelect != "" && this.jornadaSelect != ""){
                await usuarioService.filtrarEstudiantes(this.gradoSelect, this.grupoSelect, this.jornadaSelect).then(respuesta => {
                    this.estudiantesFiltrados = respuesta.data;
                    if(this.estudiantesFiltrados.length == 0){
                        toastr.warning("¡No hay estudiantes para los filtros seleccionados!");
                    }else{
                        if(tipo == 1){
                            $('#estudiantes_filtrados').DataTable().clear().draw();
                            $('#estudiantes_filtrados').DataTable().destroy();
                            setTimeout(() => {
                                this.dataTablesA("#estudiantes_filtrados", "#select-all");
                            }, 200);
                        }else{
                            $('#estudiantes_filtrados_foro').DataTable().clear().draw();
                            $('#estudiantes_filtrados_foro').DataTable().destroy();
                            setTimeout(() => {
                                this.dataTablesA("#estudiantes_filtrados_foro", "#select-all-2");
                            }, 200);
                        }
                    }
                });
            }else{
                toastr.warning("¡Todos los campos son obligatorios!");
            }  
        },
        vaciarArray(id){
            $(id).modal('hide');
            this.estudiantesFiltrados = [];
            this.gradoSelect = "";
            this.grupoSelect = "";
            this.jornadaSelect = "";
            this.tituloForo = "";
            this.descripcionForo = "";
        },
        dataTablesA(id_tabla, id_check) {
            this.table = $(id_tabla).DataTable({
                language: {
                    "decimal": "",
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Entradas",
                    "infoEmpty": "Mostrando 0 to 0 of 0 Entradas",
                    "infoFiltered": "(Filtrado de _MAX_ total entradas)",
                    "infoPostFix": "",
                    "thousands": ",",
                    "lengthMenu": "Mostrar _MENU_ Entradas",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscar:",
                    "zeroRecords": "Sin resultados encontrados",
                    "paginate": {
                        "first": "Primero",
                        "last": "Ultimo",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                },
                columnDefs: [
                    {
                        orderable: false,
                        className: 'select-checkbox', 
                        targets: 0,
                    }
                ],
                select: {
                    style: 'multi',
                    selector: 'td:first-child',
                },
                order: [[1, 'asc']]
            });

            var tabla = this.table;

            $(id_check).on('click', function () {
                if (this.checked) {
                    tabla.rows().select();
                } else {
                    tabla.rows().deselect();
                }
            });
        },
        async compartirContenido(){
            this.arrayEstudiantesCompartir = [];

            if(this.table != null){
                var selectedData = this.table.rows({ selected: true }).data().toArray();
                for (let index = 0; index < selectedData.length; index++) {
                    const element = selectedData[index];
                    var registro = this.estudiantesFiltrados.find((item) => item.nombre == element[1] && item.grupo == element[2] && item.grado == element[3] && item.jornada == element[4]);
                    if(registro != null) {
                        this.arrayEstudiantesCompartir.push(registro._id.$oid);
                    }
                }
            }

            var data = {
                ids: this.arrayEstudiantesCompartir,
                titulo: this.datos.titulo,
                ruta: 'contenido/'+this.id+'/'+this.tipo
            }

            var tabla = this.table;

            if(this.arrayEstudiantesCompartir.length > 0) {
                await usuarioService.compartirContenido(data).then(respuesta => {
                    this.vaciarArray('#modalCompartir');
                    toastr.success([].concat(respuesta.data)[0]);
                    setTimeout(()=>{
                        tabla.rows().deselect();
                    }, 300)
                });
            }else{
                toastr.warning("¡Debe seleccionar al menos un estudiante!");
            }
        },
        async crearForo(){
            this.arrayEstudiantesCompartir = [];

            if(this.table != null){
                var selectedData = this.table.rows({ selected: true }).data().toArray();
                for (let index = 0; index < selectedData.length; index++) {
                    const element = selectedData[index];
                    var registro = this.estudiantesFiltrados.find((item) => item.nombre == element[1] && item.grupo == element[2] && item.grado == element[3] && item.jornada == element[4]);
                    if(registro != null) {
                        this.arrayEstudiantesCompartir.push(registro._id.$oid);
                    }
                }
            }

            this.descripcionForo = document.querySelector(".ql-editor").innerHTML;

            var data = {
                ids: this.arrayEstudiantesCompartir,
                id_contenido: this.datos.id,
                tipo_contenido: this.tipo,
                titulo: this.tituloForo,
                descripcion: this.descripcionForo,
                ruta: 'contenido/'+this.id+'/'+this.tipo
            }

            var tabla = this.table;

            if(this.arrayEstudiantesCompartir.length > 0 && this.tituloForo != "" && this.descripcionForo != "") {
                await usuarioService.crearForo(data).then(respuesta => {
                    this.vaciarArray('#modalForo');
                    toastr.success([].concat(respuesta.data)[0]);
                    setTimeout(()=>{
                        tabla.rows().deselect();
                    }, 300)
                });
            }else{
                toastr.warning("¡Debe seleccionar al menos un estudiante!");
            }
        }
    }
}
