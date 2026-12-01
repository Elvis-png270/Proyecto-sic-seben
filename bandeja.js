// el js de la bandeja de mensajes de contacto (nomas admin)

const filas = document.getElementById("filas")

function cargar() {
  pedir("api/mensajes.php?todos=1")
    .then(function (datos) {
      filas.innerHTML = ""
      if (datos.mensajes.length === 0) {
        filas.innerHTML = '<tr><td colspan="8" class="text-center">No hay mensajes todavía.</td></tr>'
        return
      }
      datos.mensajes.forEach(function (m) {
        const fila = document.createElement("tr")
        fila.innerHTML =
          "<td>" + seguro(m.fecha) + "</td>" +
          "<td>" + seguro(m.nombre) + "</td>" +
          '<td><a class="link-cuenta" href="mailto:' + seguro(m.correo) + '">' + seguro(m.correo) + "</a></td>" +
          "<td>" + seguro(m.personaje) + "</td>" +
          "<td>" + seguro(m.seccion) + "</td>" +
          "<td>" + seguro(m.terminado) + "</td>" +
          "<td>" + seguro(m.mensaje) + "</td>" +
          '<td><button type="button" class="boton-chico peligro"><i class="fa-solid fa-trash"></i></button></td>'

        fila.querySelector("button").addEventListener("click", function () {
          preguntar("Se va a borrar el mensaje de " + m.nombre + ".").then(function (si) {
            if (!si) {
              return
            }
            pedir("api/mensajes.php?id=" + m.id, { method: "DELETE" })
              .then(function (respuesta) {
                avisoBien(respuesta.mensaje)
                cargar()
              })
              .catch(avisoMal)
          })
        })
        filas.appendChild(fila)
      })
    })
    .catch(function (error) {
      filas.innerHTML = '<tr><td colspan="8" class="text-center">' + seguro(error.message) + "</td></tr>"
    })
}

cargar()
