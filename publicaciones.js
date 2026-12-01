// el js del crud de publicaciones del panel
// todo va por AJAX (fetch) a api/publicaciones.php, la pagina nunca se recarga

const soyAdmin = document.getElementById("encabezado").dataset.rol === "admin"
const lista = document.getElementById("lista")
const vacio = document.getElementById("vacio")
const formulario = document.getElementById("formulario")
const tituloModal = document.getElementById("modal-titulo")
const inputImagen = document.getElementById("imagen")
const inputPdf = document.getElementById("pdf")
const vistaPrevia = document.getElementById("vista-previa")
const errorContenido = document.getElementById("error-contenido")
const botonGuardar = document.getElementById("boton-guardar")

// el modal de bootstrap, con esto lo abro y lo cierro desde js
const modal = new bootstrap.Modal(document.getElementById("modal"))

// si estoy editando aqui guardo el id, si es null es que estoy creando una nueva
let editando = null

const MAXIMO_IMAGEN = 2 * 1024 * 1024
const MAXIMO_PDF = 5 * 1024 * 1024

// ---------- el editor summernote ----------
// le dejo nomas los botones de cosas que el php deja pasar (negritas, listas, links...)
// va dentro de una funcion que se llama cuando ya cargo toda la pagina (DOMContentLoaded)
// porque bootstrap le pasa sus tooltips a jquery hasta ese momento, y summernote los necesita
function prenderEditor() {
  $("#contenido").summernote({
  lang: "es-ES",
  height: 220,
  placeholder: "Cuenta algo sobre GTA V: una misión, un truco, tu opinión...",
  dialogsInBody: true, // pa que la ventanita de los links salga bien encima del modal
  toolbar: [
    ["estilo", ["style"]],
    ["letra", ["bold", "italic", "underline", "clear"]],
    ["parrafo", ["ul", "ol"]],
    ["insertar", ["link"]],
    ["ver", ["undo", "redo"]]
  ],
  styleTags: ["p", "h3", "h4", "blockquote"]
  })
}

// cuantas letras de verdad tiene el editor (sin contar las etiquetas)
function letrasDelEditor() {
  const div = document.createElement("div")
  div.innerHTML = $("#contenido").summernote("code")
  return div.textContent.trim().length
}

// ---------- LEER: pido la lista y pinto las tarjetas ----------
function cargar() {
  // el admin ve todas, el usuario nomas las suyas
  const url = soyAdmin ? "api/publicaciones.php" : "api/publicaciones.php?mias=1"
  pedir(url)
    .then(function (datos) {
      lista.innerHTML = ""
      if (datos.publicaciones.length === 0) {
        vacio.textContent = "Todavía no hay publicaciones. ¡Crea la primera!"
        vacio.classList.remove("d-none")
        return
      }
      vacio.classList.add("d-none")
      datos.publicaciones.forEach(function (p) {
        lista.appendChild(crearTarjeta(p))
      })
    })
    .catch(function (error) {
      vacio.textContent = error.message
      vacio.classList.remove("d-none")
    })
}

function crearTarjeta(p) {
  const columna = document.createElement("div")
  columna.className = "col-12 col-md-6 col-lg-4"

  // el contenido ya viene limpio del php (limpiar_html), por eso si lo puedo meter como html
  // lo demas pasa por seguro() pa que no se cuele codigo
  let botonPdf = ""
  if (p.pdf) {
    botonPdf = '<a class="boton-chico" href="' + seguro(p.pdf) + '" target="_blank"><i class="fa-solid fa-file-pdf"></i> PDF</a>'
  }
  let botones = ""
  if (p.puede_editar) {
    botones =
      '<button type="button" class="boton-chico editar"><i class="fa-solid fa-pen"></i> Editar</button>' +
      '<button type="button" class="boton-chico peligro borrar"><i class="fa-solid fa-trash"></i> Borrar</button>'
  }

  columna.innerHTML =
    '<article class="tarjeta">' +
      '<img class="tarjeta-imagen" src="' + seguro(p.imagen) + '" alt="' + seguro(p.titulo) + '">' +
      '<div class="tarjeta-cuerpo">' +
        '<span class="personaje align-self-start">' + seguro(p.personaje) + '</span>' +
        '<h3 class="tarjeta-titulo">' + seguro(p.titulo) + '</h3>' +
        '<p class="tarjeta-datos">por ' + seguro(p.autor) + ' · ' + seguro(p.fecha) + '</p>' +
        '<div class="contenido-rico contenido-corto">' + p.contenido + '</div>' +
        '<div class="tarjeta-botones">' + botonPdf + botones + '</div>' +
      '</div>' +
    '</article>'

  if (p.puede_editar) {
    columna.querySelector(".editar").addEventListener("click", function () {
      abrirEditar(p.id)
    })
    columna.querySelector(".borrar").addEventListener("click", function () {
      borrar(p)
    })
  }
  return columna
}

// ---------- abrir el modal pa crear ----------
function limpiarFormulario() {
  formulario.reset()
  $("#contenido").summernote("code", "")
  formulario.querySelectorAll(".is-invalid, .is-valid").forEach(function (campo) {
    campo.classList.remove("is-invalid", "is-valid")
  })
  errorContenido.classList.add("d-none")
  document.querySelector(".note-editor").classList.remove("is-invalid-editor")
  vistaPrevia.classList.add("d-none")
  document.getElementById("pdf-actual").classList.add("d-none")
}

function abrirNueva() {
  editando = null
  limpiarFormulario()
  tituloModal.textContent = "Nueva publicación"
  modal.show()
}

document.getElementById("boton-nueva").addEventListener("click", abrirNueva)

// ---------- abrir el modal pa editar: pido esa publicacion y lleno el formulario ----------
function abrirEditar(id) {
  pedir("api/publicaciones.php?id=" + id)
    .then(function (datos) {
      const p = datos.publicacion
      editando = p.id
      limpiarFormulario()
      tituloModal.textContent = "Editar publicación"
      document.getElementById("titulo").value = p.titulo
      document.getElementById("personaje").value = p.personaje
      $("#contenido").summernote("code", p.contenido)
      // enseño la imagen que ya tiene, si sube otra se cambia
      vistaPrevia.src = p.imagen
      vistaPrevia.classList.remove("d-none")
      if (p.pdf) {
        document.getElementById("link-pdf-actual").href = p.pdf
        document.getElementById("pdf-actual").classList.remove("d-none")
      }
      modal.show()
    })
    .catch(avisoMal)
}

// la vista previa de la imagen que escogiste, URL.createObjectURL hace un link temporal al archivo
inputImagen.addEventListener("change", function () {
  const archivo = inputImagen.files[0]
  if (archivo && archivo.type.startsWith("image/")) {
    vistaPrevia.src = URL.createObjectURL(archivo)
    vistaPrevia.classList.remove("d-none")
  }
})

// ---------- validar antes de mandar ----------
function validar() {
  let bien = true

  // titulo y personaje con la validacion de html5 (required, minlength...)
  const camposNormales = [document.getElementById("titulo"), document.getElementById("personaje")]
  camposNormales.forEach(function (campo) {
    campo.classList.toggle("is-invalid", !campo.checkValidity())
    campo.classList.toggle("is-valid", campo.checkValidity())
    if (!campo.checkValidity()) {
      bien = false
    }
  })

  // el contenido: entre 20 y 5000 letras
  const letras = letrasDelEditor()
  const contenidoMal = letras < 20 || letras > 5000
  errorContenido.classList.toggle("d-none", !contenidoMal)
  document.querySelector(".note-editor").classList.toggle("is-invalid-editor", contenidoMal)
  if (contenidoMal) {
    bien = false
  }

  // la imagen: obligatoria al crear, y si hay que sea del tipo y peso correcto
  const imagen = inputImagen.files[0]
  let imagenMal = false
  if (!imagen && editando === null) {
    imagenMal = true
  }
  if (imagen && (!["image/jpeg", "image/png", "image/webp"].includes(imagen.type) || imagen.size > MAXIMO_IMAGEN)) {
    imagenMal = true
  }
  inputImagen.classList.toggle("is-invalid", imagenMal)
  if (imagenMal) {
    bien = false
  }

  // el pdf es opcional, pero si hay que sea pdf y no muy pesado
  const pdf = inputPdf.files[0]
  const pdfMal = pdf && (pdf.type !== "application/pdf" || pdf.size > MAXIMO_PDF)
  inputPdf.classList.toggle("is-invalid", Boolean(pdfMal))
  if (pdfMal) {
    bien = false
  }

  return bien
}

// ---------- CREAR o EDITAR: mando el formulario con FormData (porque lleva archivos) ----------
formulario.addEventListener("submit", function (evento) {
  evento.preventDefault()
  if (!validar()) {
    Swal.fire({ icon: "warning", title: "Te faltó algo", text: "Revisa los campos en rojo.", confirmButtonColor: "#b84a00" })
    return
  }

  // FormData junta todos los campos con name del formulario, archivos incluidos
  const datos = new FormData(formulario)
  datos.set("contenido", $("#contenido").summernote("code"))

  let url = "api/publicaciones.php"
  if (editando !== null) {
    url = url + "?id=" + editando
    datos.append("_metodo", "PUT")
    if (document.getElementById("quitar-pdf").checked) {
      datos.append("quitar_pdf", "1")
    }
  }

  botonGuardar.disabled = true
  pedir(url, { method: "POST", body: datos })
    .then(function (respuesta) {
      modal.hide()
      avisoBien(respuesta.mensaje)
      cargar()
    })
    .catch(avisoMal)
    .finally(function () {
      botonGuardar.disabled = false
    })
})

// ---------- BORRAR ----------
function borrar(p) {
  preguntar('Se va a borrar "' + p.titulo + '" con su imagen y su PDF. No se puede deshacer.').then(function (si) {
    if (!si) {
      return
    }
    pedir("api/publicaciones.php?id=" + p.id, { method: "DELETE" })
      .then(function (respuesta) {
        avisoBien(respuesta.mensaje)
        cargar()
      })
      .catch(avisoMal)
  })
}

// cuando ya cargo la pagina prendo el editor y cargo la lista
// y si vengo del boton "nueva publicacion" del inicio abro el modal de una vez
document.addEventListener("DOMContentLoaded", function () {
  prenderEditor()
  cargar()
  if (new URLSearchParams(window.location.search).has("nueva")) {
    abrirNueva()
  }
})
