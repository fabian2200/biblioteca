import {http} from "./http_services";

export function listarMentafactosAsignatura(asignatura) {
    return http().get('/api/v1/mentefactos', {params: {asignatura}});
}