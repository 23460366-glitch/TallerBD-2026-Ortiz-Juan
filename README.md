# Sistema de Control de Préstamos de Equipo Tecnológico

## Propósito de la aplicación

Aplicación web para el Departamento de Soporte y Servicios Tecnológicos. Su objetivo es llevar un registro confiable del inventario de equipos y gestionar los prestamos al personal de la institución. El sistema busca evitar problemas comunes como prestamos duplicados, falta de seguimiento en devoluciones y extravíos.

## Modelo de datos

La base de datos relacional está estructurada para garantizar la integridad de los prestamos mediante las siguiente tablas:
**equipos:** Catalogo del material bajo resguardo, utilizando el ID de inventario como clave primaria.
**solicitantes:** Registro de las personas que piden los equipos.
**encargados:** Personal del departamento de soporte con acceso al sistema.
**prestamos:** Tabla transaccional que registra las entregas y devoluciones. Relaciona que equipo se prestó, a quién, quién lo autorizo y las fechas de la operación mediante llaves foráneas.

