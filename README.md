# Red API Compra Shared

Repositorio centralizado para el consumo y gestión de datos de compras públicas de ChileCompra. 
Este proyecto está diseñado bajo una arquitectura modular (monorepo) para permitir el desarrollo 
con diferentes lenguajes (PHP, Python, etc.) de forma aislada.

## Estructura del Proyecto
- `php_api/`: Implementación inicial en PHP para consumo de la API de Mercado Público.
- `docs/`: Documentación técnica y de negocio.

## API de Mercado Público (ChileCompra)
Este proyecto integra datos en tiempo real de [Mercado Público](https://www.chilecompra.cl/api/).
- **Acceso:** Requiere un `ticket` (token) que se obtiene vía Clave Única desde el portal oficial.
- **Datos disponibles:** Licitaciones, órdenes de compra, compradores y proveedores.
- **Formatos:** JSON, XML.

## Primeros pasos
1. Clona el repositorio.
2. Navega a la carpeta del lenguaje deseado (ej. `cd php_api`).
3. Crea tu archivo `.env` basado en `.env.example` para configurar tu `TICKET_API_MERCADO_PUBLICO`.
4. Instala las dependencias necesarias.




25/05/2026 Mauro DIA 1 investigación

# Aprendizajes y Hallazgos · POC API Compra Ágil

## 1. Validación inicial de la API v2

Durante las pruebas se logró validar correctamente el acceso a la nueva API de Compra Ágil v2 de Mercado Público:

```txt
https://api2.mercadopublico.cl/v2/compra-agil
```

Se comprobó:

* autenticación mediante header `ticket`
* consultas por código específico
* consultas paginadas
* estructura general de payload
* diferencias entre endpoints de listado y detalle

---

## 2. Diferencias entre API v1 y v2

La v2 introduce una estructura más semántica y tipada.

Ejemplo:

Antes (v1):

```json
"estado": 6
```

Ahora (v2):

```json
"estado": {
  "id_estado": 6,
  "codigo": "desierta",
  "glosa": "Desierta"
}
```

Esto implica que la API ya no entrega únicamente datos planos, sino entidades estructuradas.

---

## 3. Importancia del modelo local propio

Uno de los principales descubrimientos fue entender que no basta con consumir la API directamente.

El valor real aparece cuando:

* los datos se almacenan localmente,
* se historizan,
* se comparan entre ejecuciones,
* y se transforman en una representación propia.

La idea comenzó a evolucionar desde:

```txt
“consultar compras ágiles”
```

hacia:

```txt
“crear una memoria viva del comportamiento de compra pública”
```

---

## 4. Problemas operacionales detectados

La API v2 presentó comportamientos intermitentes:

```json
{
  "success": "ERROR",
  "errors": [
    {
      "codigo": "ERROR_INTERNO",
      "mensaje": "Servicio no disponible, intente nuevamente más tarde"
    }
  ]
}
```

Esto permitió identificar la necesidad de:

* retries automáticos
* cache local
* paginación controlada
* límites de procesamiento
* sincronización incremental
* tolerancia a fallos

Se concluyó que el sistema debe diseñarse como un observador resiliente y no como un crawler agresivo.

---

## 5. Paginación y límites

Se implementaron pruebas de:

* `tamano_pagina`
* `numero_pagina`
* límites locales (`max_paginas`)

Esto permitió evitar:

* bloqueos del navegador
* uso excesivo de memoria
* respuestas demasiado grandes
* timeouts de PHP

---

## 6. Descubrimiento de la necesidad de snapshots

Los JSON guardados en:

```txt
php_api/data/
```

comenzaron a verse no solo como archivos temporales, sino como snapshots históricos.

Esto abre posibilidades como:

* timelines
* comparación día a día
* detección de cambios
* llamados recurrentes
* evolución de estados
* patrones institucionales

---

## 7. Dirección futura del proyecto

El enfoque futuro ya no será únicamente técnico.

La nueva dirección apunta a construir:

* una capa de interpretación sobre Mercado Público
* visualizaciones vivas
* detección de comportamiento repetitivo
* clusters temáticos
* memoria institucional
* narrativa de actividad pública

El objetivo deja de ser solo “mostrar datos” y comienza a transformarse en:

```txt
un observatorio vivo de comportamiento de compra pública
```

---

## 8. Próximos POC sugeridos

### Fase 1

Normalizar todos los JSON históricos a un formato propio.

### Fase 2

Construir un índice local persistente.

### Fase 3

Detectar:

* repeticiones
* cambios de estado
* compras recurrentes
* organismos activos

### Fase 4

Visualización experimental:

* tarjetas
* timelines
* mapas relacionales
* clusters semánticos
* actividad temporal

---

## 9. Conclusión del día

El mayor aprendizaje no fue técnico.

Fue comprender que el valor no está en la API misma, sino en la capacidad de construir memoria, contexto y lectura humana sobre datos públicos fragmentados.
