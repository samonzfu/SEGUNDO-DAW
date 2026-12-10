
// ARRAY DONDE GUARDAREMOS LOS PRODUCTOS DEL CARRITO

let carrito = [];


// FUNCIÓN PARA AÑADIR PRODUCTOS AL CARRITO

function anadirAlCarrito(producto) {

    // Buscamos si el producto ya existe en el carrito
    let productoEncontrado = carrito.find(function(elemento) {
        return elemento.nombre === producto.nombre;
    });

    if (productoEncontrado) {

        // Si existe, aumentamos su cantidad
        productoEncontrado.cantidad++;

    } else {

        // Si no existe, lo añadimos al carrito
        carrito.push({
            nombre: producto.nombre,
            precio: producto.precio,
            cantidad: 1
        });

    }

    // Actualizamos el carrito en pantalla
    mostrarCarrito();
}


// FUNCIÓN PARA MOSTRAR EL CARRITO

function mostrarCarrito() {

    // Buscamos el contenedor del carrito
    let contenedor = document.querySelector("#productos-carrito");

    // Borramos el contenido anterior para actualizarlo
    contenedor.innerHTML = "";

    // Si el carrito está vacío, mostramos un mensaje
    if (carrito.length === 0) {

        contenedor.innerHTML = "<p>Tu carrito está vacío.</p>";

    } else {

        // Recorremos todos los productos del carrito
        for (let i = 0; i < carrito.length; i++) {

            let producto = carrito[i];

            // Calculamos el subtotal
            let subtotal = producto.precio * producto.cantidad;

            // Creamos un elemento para el producto
            let elemento = document.createElement("div");

            elemento.className = "producto-carrito";

            elemento.innerHTML = `
                <h3>${producto.nombre}</h3>

                <p>Precio: ${producto.precio.toFixed(2)} €</p>

                <p>
                    Cantidad: ${producto.cantidad}
                </p>

                <p>
                    Subtotal: ${subtotal.toFixed(2)} €
                </p>

                <button class="btn-restar" type="button">-</button>
                <button class="btn-sumar" type="button">+</button>
                <button class="btn-eliminar" type="button">Eliminar</button>
            `;

            // Añadimos los eventos a los botones
            elemento.querySelector(".btn-restar").addEventListener("click", function() {
                cambiarCantidad(i, -1);
            });

            elemento.querySelector(".btn-sumar").addEventListener("click", function() {
                cambiarCantidad(i, 1);
            });

            elemento.querySelector(".btn-eliminar").addEventListener("click", function() {
                eliminarProducto(i);
            });

            // Añadimos el producto al carrito visual
            contenedor.appendChild(elemento);
        }
    }

    // Actualizamos el precio total
    actualizarTotal();

    // Actualizamos la cantidad de productos de la cabecera
    actualizarCantidadCarrito();
}


// FUNCIÓN PARA CAMBIAR LA CANTIDAD

function cambiarCantidad(indice, cantidad) {

    // Modificamos la cantidad del producto
    carrito[indice].cantidad += cantidad;

    // Si llega a cero, eliminamos el producto
    if (carrito[indice].cantidad <= 0) {

        carrito.splice(indice, 1);

    }

    // Volvemos a mostrar el carrito
    mostrarCarrito();
}


// FUNCIÓN PARA ELIMINAR UN PRODUCTO

function eliminarProducto(indice) {

    // Eliminamos el producto del array
    carrito.splice(indice, 1);

    // Actualizamos el carrito
    mostrarCarrito();
}


// FUNCIÓN PARA CALCULAR EL TOTAL

function actualizarTotal() {

    let total = 0;

    // Recorremos el carrito
    for (let i = 0; i < carrito.length; i++) {

        total += carrito[i].precio * carrito[i].cantidad;

    }

    // Mostramos el total en HTML
    document.querySelector("#total").textContent =
        total.toFixed(2) + " €";
}


// FUNCIÓN PARA ACTUALIZAR EL CONTADOR

function actualizarCantidadCarrito() {

    let cantidadTotal = 0;

    // Sumamos las unidades de todos los productos
    for (let i = 0; i < carrito.length; i++) {

        cantidadTotal += carrito[i].cantidad;

    }

    // Actualizamos el número de la cabecera
    document.querySelector("#cantidad-carrito").textContent =
        cantidadTotal;
}

// MOSTRAR EL CARRITO AL CARGAR LA PÁGINA

mostrarCarrito();