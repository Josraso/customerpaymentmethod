# Cambios

## 1.1.0 — 2026-12-28

- **Cambio importante:** los clientes sin método asignado ven ahora todos los métodos de pago. Antes no veían ninguno.
- Los pedidos a 0 € se pueden terminar aunque el cliente esté limitado.
- PrestaShop 1.7: ya no usa ningún override. Al actualizar se borra el de la versión anterior y la configuración confirma que no queda.
- La gestión pasa a Módulos > Configurar. Desaparece la pestaña del menú.
- Se pueden asignar varios clientes a la vez o un grupo entero, también a quien no tenía método. Se busca por nombre, email, empresa o ID.
- Aviso si la compra como invitado está activada, porque permite saltarse el límite.
- Aviso si hay clientes con un método asignado que está desactivado o desinstalado.
- Al borrar un cliente se borra su asignación.
- Al desinstalar el módulo se conservan las asignaciones.
- El campo "ID forma de pago" ya no se muestra. Sus datos no se borran, salvo al cambiar de método a un cliente.
- Actualizaciones desde la propia tienda.

## 1.0.4

- Versión anterior.
