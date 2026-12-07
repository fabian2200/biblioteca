import * as adminService from "../services/admin";

export default {
    methods: {
        select_radio_0(id, rb){
           document.querySelector('#card01').checked = false;
           document.querySelector('#card02').checked = false;
           document.querySelector('#card03').checked = false;

           document.querySelector('#'+rb).checked = true;

            for (let index = 1; index <= 3; index++) {
                let id_l = "r0"+index;
                if(id == id_l){
                    document.getElementById(id_l).classList.remove("card_radio");    
                    document.getElementById(id_l).classList.add("card_radio_active");
                }else{
                    document.getElementById(id_l).classList.add("card_radio");    
                    document.getElementById(id_l).classList.remove("card_radio_active");
                }
            }  
            
            this.tipo_subida = $("input[name='tipo_subida']:checked").val();
            
            if(this.tipo_subida == "asignatura"){
                this.asignaturas_filtradas = this.asignaturas;
            }else{
                if(this.tipo_subida == "modulo transversal"){
                    this.asignaturas_filtradas = this.modulos;
                }else{
                    this.asignaturas_filtradas = this.modulos_e;
                    this.select_radio_1('r3', 'card3');
                }
            }

            if(this.tipo_subida == "modulo e"){
                document.getElementById("r3").classList.remove("disabled_div");
                for (let index = 1; index < 3; index++) {
                    let id_l = "r"+index;
                    document.getElementById(id_l).classList.add("disabled_div");
                }
            } else{
                document.getElementById("r3").classList.add("disabled_div");
                document.querySelector('#card3').checked = false;
                document.getElementById("r3").classList.add("card_radio");    
                document.getElementById("r3").classList.remove("card_radio_active");
                for (let index = 1; index < 3; index++) {
                    let id_l = "r"+index;
                    document.getElementById(id_l).classList.remove("disabled_div");
                }
            }
        },
        select_radio_1(id, rb){
           
            document.querySelector('#card1').checked = false;
            document.querySelector('#card2').checked = false;
            document.querySelector('#card3').checked = false;

            document.querySelector('#'+rb).checked = true;

           for (let index = 1; index < 4; index++) {
               let id_l = "r"+index;
               if(id == id_l){
                   document.getElementById(id_l).classList.remove("card_radio");    
                   document.getElementById(id_l).classList.add("card_radio_active");
               }else{
                   document.getElementById(id_l).classList.add("card_radio");    
                   document.getElementById(id_l).classList.remove("card_radio_active");
               }
           }   

           this.tipo_contenido = $("input[name='tipo_contenido']:checked").val();
        },
        select_radio_2(id, rb){
            for (let index = 0; index < this.asignaturas_filtradas.length; index++) {
                document.querySelector('#carda'+index).checked = false;
            }
        
            document.querySelector('#'+rb).checked = true;

            for (let index = 0; index < this.asignaturas_filtradas.length; index++) {
                let id_l = "ra"+index;
                if(id == id_l){
                    document.getElementById(id_l).classList.remove("card_radio");    
                    document.getElementById(id_l).classList.add("card_radio_active");
                }else{
                    document.getElementById(id_l).classList.add("card_radio");    
                    document.getElementById(id_l).classList.remove("card_radio_active");
                }
            }   

            this.asignatura = $("input[name='asignatura']:checked").val();
        },
        select_radio_3(id, rb){
            for (let index = 1; index <= 11; index++) {
                document.querySelector('#cardg'+index).checked = false;
            }
        
            document.querySelector('#'+rb).checked = true;

            for (let index = 1; index <= 11; index++) {
                let id_l = "rg"+index;
                if(id == id_l){
                    document.getElementById(id_l).classList.remove("card_radio");    
                    document.getElementById(id_l).classList.add("card_radio_active");
                }else{
                    document.getElementById(id_l).classList.add("card_radio");    
                    document.getElementById(id_l).classList.remove("card_radio_active");
                }
            }   

            this.grado = $("input[name='grado']:checked").val();
        }
    }
}
