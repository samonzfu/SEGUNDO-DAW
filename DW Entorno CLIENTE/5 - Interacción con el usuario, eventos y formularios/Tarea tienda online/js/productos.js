
// ARRAY DE PRODUCTOS DE BOLLERÍA

const bolleria = [

    {
        nombre: "Croissant de mantequilla",
        precio: 1.25,
        descripcion: "Croissant artesanal de mantequilla.",
        imagen: "img/croissant-mantequilla.jpg"
    },

    {
        nombre: "Croissant de chocolate",
        precio: 1.80,
        descripcion: "Croissant relleno de chocolate.",
        imagen: "img/croissant-chocolate.jpg"
    },

    {
        nombre: "Napolitana de chocolate",
        precio: 1.50,
        descripcion: "Hojaldre relleno de chocolate.",
        imagen: "img/napolitana.jpg"
    },

    {
        nombre: "Panini",
        precio: 2.00,
        descripcion: "Panini recién horneado.",
        imagen: "img/panini.jpg"
    },

    {
        nombre: "Donut",
        precio: 2.00,
        descripcion: "Donut dulce y esponjoso.",
        imagen: "img/donut.jpg"
    }

];


// ARRAY DE PRODUCTOS DE TARTAS

const tartas = [

    {
        nombre: "Tarta de queso",
        precio: 22.50,
        descripcion: "Tarta cremosa de queso.",
        imagen: "img/tarta-queso.jpg"
    },

    {
        nombre: "Brownie de chocolate",
        precio: 10.50,
        descripcion: "Brownie casero de chocolate.",
        imagen: "img/brownie.jpg"
    },

    {
        nombre: "Tarta de zanahoria",
        precio: 19.90,
        descripcion: "Bizcocho de zanahoria con crema.",
        imagen: "img/tarta-zanahoria.jpg"
    },

    {
        nombre: "Tarta Red Velvet",
        precio: 24.90,
        descripcion: "Bizcocho rojo con crema de queso.",
        imagen: "img/red-velvet.jpg"
    },

    {
        nombre: "Tarta tres leches",
        precio: 29.50,
        descripcion: "Bizcocho bañado en tres tipos de leche.",
        imagen: "img/tres-leches.jpg"
    }

];



// FUNCIÓN PARA MOSTRAR LOS PRODUCTOS

function mostrarProductos(productos, contenedorId) {

    // Buscamos el contenedor HTML donde aparecerán los productos
    const contenedor = document.querySelector("#" + contenedorId);

    // Recorremos todos los productos del array
    for (let i = 0; i < productos.length; i++) {

        // Guardamos el producto actual
        let producto = productos[i];

        // Creamos una tarjeta HTML
        let tarjeta = document.createElement("div");

        // Le asignamos una clase CSS
        tarjeta.className = "producto-card";

        // Introducimos el contenido de la tarjeta
        tarjeta.innerHTML = `
            <img src="${producto.imagen}" 
                 alt="${producto.nombre}" 
                 class="producto-imagen">

            <h3>${producto.nombre}</h3>

            <p>${producto.descripcion}</p>

            <p class="producto-precio">
                ${producto.precio.toFixed(2)} €
            </p>

            <button class="btn-anadir" type="button">
                Añadir al carrito
            </button>
        `;

        // Buscamos el botón de esta tarjeta
        let boton = tarjeta.querySelector(".btn-anadir");

        // Cuando hacemos clic, añadimos el producto al carrito
        boton.addEventListener("click", function() {
            anadirAlCarrito(producto);
        });

        // Añadimos la tarjeta al contenedor
        contenedor.appendChild(tarjeta);

    }

}

// MOSTRAR LOS PRODUCTOS EN SUS CATÁLOGOS

mostrarProductos(bolleria, "catalogo-bolleria");

mostrarProductos(tartas, "catalogo-tartas");