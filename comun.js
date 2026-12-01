// cosas que usan todos los js del panel

// el token de seguridad que puso php en el <meta name="csrf"> (en el login todavia no hay)
let tokenCsrf = ""
const metaCsrf = document.querySelector('meta[name="csrf"]')
if (metaCsrf) {
  tokenCsrf = metaCsrf.content
}

// pedir() le habla a la api con fetch (eso es AJAX: la pagina no se recarga)
// le pone el token, lee el json que contesta y si salio mal avienta el error pa que lo cache el .catch
function pedir(url, opciones = {}) {
  opciones.headers = opciones.headers || {}
  opciones.headers["X-CSRF-Token"] = tokenCsrf
  // si mando un objeto normal lo convierto en json, si es FormData (con archivos) lo mando tal cual
  if (opciones.body && !(opciones.body instanceof FormData)) {
    opciones.headers["Content-Type"] = "application/json"
    opciones.body = JSON.stringify(opciones.body)
  }
  return fetch(url, opciones).then(function (respuesta) {
    // si la sesion ya se cerro (401) lo mando al login
    if (respuesta.status === 401 && !url.includes("login.php")) {
      window.location.href = "login.php?privada=1"
    }
    return respuesta.json().catch(function () {
      return { ok: false, error: "El servidor contestó algo raro." }
    }).then(function (datos) {
      if (!respuesta.ok || !datos.ok) {
        throw new Error(datos.error || "Algo salió mal.")
      }
      return datos
    })
  })
}

// las ventanitas de sweetalert que uso en todos lados
function avisoBien(texto) {
  return Swal.fire({ icon: "success", title: "¡Listo!", text: texto, confirmButtonColor: "#237a30", timer: 1800 })
}

function avisoMal(error) {
  // si fetch ni siquiera llego al servidor el error es de red
  let texto = error.message
  if (error instanceof TypeError) {
    texto = "No hay conexión con el servidor. Revisa que XAMPP esté prendido."
  }
  return Swal.fire({ icon: "error", title: "Ups", text: texto, confirmButtonColor: "#b84a00" })
}

function preguntar(texto) {
  return Swal.fire({
    icon: "warning",
    title: "¿Seguro?",
    text: texto,
    showCancelButton: true,
    confirmButtonText: "Sí, borrar",
    cancelButtonText: "Cancelar",
    confirmButtonColor: "#b3261e",
    cancelButtonColor: "#6b685e"
  }).then(function (resultado) {
    return resultado.isConfirmed
  })
}

// pa poner texto dentro del html sin que se cuele codigo (lo mismo que e() de php)
function seguro(texto) {
  const div = document.createElement("div")
  div.textContent = texto == null ? "" : String(texto)
  return div.innerHTML
}

// los avisos que vienen en la url (ej. login.php?salio=1), salen una vez con sweetalert
const parametros = new URLSearchParams(window.location.search)
if (parametros.has("salio")) {
  Swal.fire({ icon: "info", title: "Sesión cerrada", text: "¡Nos vemos en Los Santos!", confirmButtonColor: "#237a30" })
}
if (parametros.has("privada")) {
  Swal.fire({ icon: "warning", title: "Primero entra", text: "Esa página es privada, inicia sesión para verla.", confirmButtonColor: "#b84a00" })
}
if (parametros.has("sin_permiso")) {
  Swal.fire({ icon: "error", title: "Sin permiso", text: "Esa sección es solo para administradores.", confirmButtonColor: "#b84a00" })
}
// le quito el aviso a la url pa que no vuelva a salir si recargas
if (parametros.has("salio") || parametros.has("privada") || parametros.has("sin_permiso")) {
  window.history.replaceState(null, "", window.location.pathname)
}
