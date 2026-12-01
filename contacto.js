// aqui agarro todo lo del formulario con querySelector, es como el getElementById pero usa # pa los id y . pa las clases
var formulario = document.querySelector("#formulario")
var nombre = document.querySelector("#nombre")
var correo = document.querySelector("#correo")
var personaje = document.querySelector("#personaje")
var seccion = document.querySelector("#seccion")
var mensaje = document.querySelector("#mensaje")
var errorTerminado = document.querySelector("#error-terminado")
var contadorLetras = document.querySelector("#contador-letras")
var listaMensajes = document.querySelector("#lista-mensajes")
var vacio = document.querySelector("#vacio")
var botonEnviar = document.querySelector(".enviar")

// querySelectorAll agarra TODOS los que coincidan, aqui todos los campos que se tienen que revisar
var campos = document.querySelectorAll("#formulario .form-control, #formulario .form-select, #acepto")

// esto se pone en true cuando ya intentaste enviar una vez, pa que de ahi en adelante te vaya marcando los errores mientras escribes
var yaIntento = false

// revisa un campo nomas, el checkValidity() es de html5 y te dice true si cumple con el required, minlength, type email, etc
// classList.add le pone una clase y classList.remove se la quita, bootstrap pinta rojo con is-invalid y verde con is-valid
function revisarCampo(campo) {
  if (campo.checkValidity()) {
    campo.classList.remove("is-invalid")
    campo.classList.add("is-valid")
    return true
  } else {
    campo.classList.remove("is-valid")
    campo.classList.add("is-invalid")
    return false
  }
}

// los radio son varios con el mismo name, entonces reviso si hay alguno con :checked (palomeado)
function revisarTerminado() {
  var escogido = document.querySelector("input[name='terminado']:checked")
  if (escogido == null) {
    errorTerminado.classList.add("mostrar-error")
    return false
  } else {
    errorTerminado.classList.remove("mostrar-error")
    return true
  }
}

// addEventListener es pa escuchar cosas que pasan, aqui el "input" pasa cada que escribes una letra
// el contador de letras se actualiza solo
mensaje.addEventListener("input", function () {
  contadorLetras.innerHTML = mensaje.value.length + " / 300"
})

// cuando ya intentaste enviar, cada que escribes o cambias algo se vuelve a revisar ese campo
// el forEach es como un for que pasa por cada campo de la lista
campos.forEach(function (campo) {
  campo.addEventListener("input", function () {
    if (yaIntento) {
      revisarCampo(campo)
    }
  })
  campo.addEventListener("change", function () {
    if (yaIntento) {
      revisarCampo(campo)
    }
  })
})

// lo mismo pa los radio
document.querySelectorAll("input[name='terminado']").forEach(function (radio) {
  radio.addEventListener("change", function () {
    if (yaIntento) {
      revisarTerminado()
    }
  })
})

// el "submit" pasa cuando le picas al boton de enviar
formulario.addEventListener("submit", function (e) {
  // el preventDefault() evita que la pagina se recargue al enviar, que es lo que hace un form normalmente
  e.preventDefault()
  yaIntento = true

  // reviso todos los campos y si alguno falla todoBien se hace false
  var todoBien = true
  campos.forEach(function (campo) {
    if (revisarCampo(campo) == false) {
      todoBien = false
    }
  })
  if (revisarTerminado() == false) {
    todoBien = false
  }

  if (todoBien == false) {
    Swal.fire({
      title: "Te faltó algo",
      text: "Revisa los campos que salen en rojo.",
      icon: "error",
      confirmButtonText: "Va, lo reviso",
      confirmButtonColor: "#b84a00"
    })
    return
  }

  // si todo esta bien armo el mensaje con lo que escribiste
  // la fecha ya no la pongo yo, la pone la base de datos sola cuando lo guarda
  var nuevo = {
    nombre: nombre.value,
    correo: correo.value,
    personaje: personaje.value,
    seccion: seccion.value,
    terminado: document.querySelector("input[name='terminado']:checked").value,
    mensaje: mensaje.value
  }

  // desactivo el boton mientras se manda, pa que no lo manden dos veces por picarle rapido
  botonEnviar.disabled = true

  // fetch le manda los datos al php sin recargar la pagina
  // method POST es pa mandar datos, el header avisa que van en json, y JSON.stringify convierte el objeto en texto
  fetch("api/guardar_mensaje.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(nuevo)
  })
    // el .then espera a que conteste el php, y respuesta.json() convierte lo que contesto en objeto de js
    .then(function (respuesta) {
      return respuesta.json()
    })
    .then(function (resultado) {
      // el php contesta ok true si lo guardo, o ok false con el error si algo estaba mal
      if (resultado.ok) {
        Swal.fire({
          title: "¡Mensaje enviado!",
          text: "Gracias " + nuevo.nombre + ", tu opinión ya se guardó y salió en la lista.",
          icon: "success",
          confirmButtonText: "De nada",
          confirmButtonColor: "#237a30"
        })
        // limpio el formulario, le quito los colores y vuelvo a pedir la lista pa que salga el nuevo
        formulario.reset()
        limpiarColores()
        pintarMensajes()
      } else {
        Swal.fire({
          title: "No se guardó",
          text: resultado.error,
          icon: "error",
          confirmButtonText: "Va",
          confirmButtonColor: "#b84a00"
        })
      }
    })
    // el .catch pasa si no se pudo hablar con el php (por ejemplo si no esta prendido xampp)
    .catch(function () {
      Swal.fire({
        title: "Sin conexión",
        text: "No se pudo conectar con el servidor. Intenta más tarde.",
        icon: "error",
        confirmButtonText: "Va",
        confirmButtonColor: "#b84a00"
      })
    })
    // el .finally pasa siempre al final, salga bien o mal, y vuelvo a prender el boton
    .finally(function () {
      botonEnviar.disabled = false
    })
})

// cuando le picas a limpiar tambien quito los colores
document.querySelector("#limpiar").addEventListener("click", function () {
  limpiarColores()
})

function limpiarColores() {
  yaIntento = false
  campos.forEach(function (campo) {
    campo.classList.remove("is-valid")
    campo.classList.remove("is-invalid")
  })
  errorTerminado.classList.remove("mostrar-error")
  contadorLetras.innerHTML = "0 / 300"
}

// le pide al php los ultimos mensajes y los pinta en la pagina
// el createElement crea una etiqueta nueva desde js y el appendChild la mete adentro de la lista
function pintarMensajes() {
  fetch("api/mensajes.php")
    .then(function (respuesta) {
      return respuesta.json()
    })
    .then(function (resultado) {
      // si el php contesto con error lo mando al catch de abajo
      if (!resultado.ok) {
        throw new Error(resultado.error)
      }
      var guardados = resultado.mensajes
      listaMensajes.innerHTML = ""

      if (guardados.length == 0) {
        vacio.innerHTML = "Todavía no hay mensajes, ¡sé el primero!"
        vacio.classList.remove("d-none")
      } else {
        // d-none es la clase de bootstrap pa esconder algo
        vacio.classList.add("d-none")
      }

      // el php ya los manda del mas nuevo al mas viejo, entonces nomas los recorro en orden
      for (var i = 0; i < guardados.length; i++) {
        var tarjeta = document.createElement("article")
        tarjeta.classList.add("mensaje-guardado")

        var titulo = document.createElement("p")
        titulo.classList.add("mensaje-nombre")
        titulo.textContent = guardados[i].nombre + " · fan de " + guardados[i].personaje

        var texto = document.createElement("p")
        texto.classList.add("mensaje-texto")
        // uso textContent y no innerHTML pa que si alguien escribe etiquetas no se metan a la pagina
        texto.textContent = guardados[i].mensaje

        var datos = document.createElement("p")
        datos.classList.add("mensaje-datos")
        datos.textContent = "Le gustó: " + guardados[i].seccion + " · ¿Lo terminó?: " + guardados[i].terminado + " · " + guardados[i].fecha

        tarjeta.appendChild(titulo)
        tarjeta.appendChild(texto)
        tarjeta.appendChild(datos)
        listaMensajes.appendChild(tarjeta)
      }
    })
    // si no hay php (por ejemplo abriendo la pagina con doble clic) cae aqui
    .catch(function () {
      listaMensajes.innerHTML = ""
      vacio.innerHTML = "No se pudieron cargar los mensajes. La base de datos solo funciona en un servidor con PHP."
      vacio.classList.remove("d-none")
    })
}

// al abrir la pagina pinto los que ya habia
pintarMensajes()
