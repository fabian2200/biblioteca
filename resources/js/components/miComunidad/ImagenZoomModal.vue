<template>
    <div class="modal fade text-left" id="modImagenZoom" tabindex="-1" role="dialog" aria-labelledby="myModalLabel15"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg " role="document">
            <div class="modal-content" style="height: 625px;">
                <div class="modal-body" style="height: 100%;">
                    <div id='ListEval' style="width: 100%; height: 540px;overflow: auto;text-align: center;display: flex;justify-content: center;align-items: center;">
                        <inner-image-zoom style="height: 500px;" zoomScale="1" :src="ruta" />
                    </div>
                    <div style="text-align: center; margin-top: 10px;">
                        <button @click.prevent="$emit('descargar')"  type="button" class="btn btn-success"><i class="fas fa-cloud-download-alt"></i> Descargar</button>
                        <button style="margin-left: 20px;" type="button" id="btn_salir" class="btn btn-danger" data-dismiss="modal"><i class="ft-corner-up-left position-right"></i><i class="fas fa-times"></i> Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import InnerImageZoom from 'vue-inner-image-zoom';

export default {
    name: 'ImagenZoomModal',
    components: { InnerImageZoom },
    props: { ruta: { type: String, default: '' } },
    emits: ['descargar']
}
</script>
