# Informe de investigación

**Título:** Efecto del contexto del esquema en la precisión de la generación de SQL a partir de lenguaje natural con modelos de lenguaje (caso QueryBI AI)
**Curso:** Aplicaciones Distribuidas I · **Grupo 04**
**Integrantes:** _(completar)_ · **Fecha:** _(completar)_

> **Cómo usar este documento.** Las secciones 1–4 (problema, hipótesis, método) ya describen el experimento tal como está implementado en la aplicación. La sección **5 (Resultados)** se completa **después de ejecutar el experimento** (`php artisan querybi:experiment-report 1 --output=resultados.md`); no contiene cifras porque dependen del modelo y de su clave. Las secciones 6 y 8 traen guías de redacción condicionadas a lo que se observe.

---

## Resumen _(completar con los resultados)_

Plantilla: *Se evaluó cómo cambia la precisión de ejecución de las consultas SQL generadas por el modelo `<modelo>` al variar el contexto recibido (sin esquema, esquema básico, esquema completo con descripciones y reglas de negocio, y esquema completo con ejemplos), sobre 40 preguntas en español de una base de ventas. La precisión pasó de **X %** (línea base) a **Y %** (mejor enfoque), diferencia **significativa / no significativa** (McNemar, p = **Z**). Los errores dominantes fueron **…**. Se concluye que …*

## 1. Introducción y problema

Los usuarios de negocio necesitan información que está en bases de datos, pero no dominan SQL. Los modelos de lenguaje (LLM) pueden traducir preguntas a SQL (*Text-to-SQL*), pero sin conocer la base **inventan** tablas y columnas, ignoran reglas de negocio (p. ej. qué es una «venta realizada») y producen consultas inválidas o con resultados incorrectos. QueryBI AI propone entregar al modelo el **contexto del esquema** y validar el SQL antes de ejecutarlo. Este informe mide cuánto aporta cada componente de ese contexto.

## 2. Pregunta de investigación e hipótesis

**Pregunta:** ¿En qué medida mejora la precisión (*execution accuracy*) de las consultas SQL generadas por un LLM cuando se le proporciona el contexto del esquema de la base de datos —y, además, descripciones de negocio y ejemplos— frente a recibir solo la pregunta en lenguaje natural?

| Hipótesis | Enunciado |
|---|---|
| **H1** | Incluir el esquema aumenta significativamente la precisión respecto a la línea base. |
| **H2** | Las descripciones de campos y las reglas de negocio mejoran la precisión frente al esquema básico (solo nombres). |
| **H3** | Los ejemplos *few-shot* aportan una mejora adicional, sobre todo en consultas difíciles. |

## 3. Marco de referencia (breve)

- **Text-to-SQL** y evaluación por **ejecución**: los *benchmarks* Spider (Yu et al., 2018) y BIRD (Li et al., 2023) evalúan comparando los *resultados* de ejecutar la consulta generada y la de referencia, no el texto SQL (que admite muchas formulaciones equivalentes). Este trabajo adopta ese criterio.
- **Enlace al esquema** (*schema linking*): relacionar los términos de la pregunta con tablas y columnas; es el cuello de botella típico y lo que el contexto del esquema busca resolver.
- **Estadística:** intervalo de confianza de Wilson (1927) para proporciones y prueba de McNemar (1947) para comparar dos clasificadores sobre los **mismos** casos (muestras pareadas).

*(Complete con las referencias formales que cite en su informe.)*

## 4. Método

### 4.1 Diseño

Experimento controlado **intra-casos**: los mismos 40 casos se ejecutan con cada enfoque, de modo que las diferencias se deben al contexto y no a la dificultad de las preguntas.

| Tipo | Variable |
|---|---|
| **Independiente** | Enfoque de *prompt*: `baseline`, `schema_basic`, `schema_full`, `schema_fewshot` |
| **Dependiente** | Precisión de ejecución (resultado idéntico al SQL de referencia); secundarias: % válido, % ejecutable, latencia, tokens, costo |
| **Controladas** | Modelo y proveedor, temperatura (0), base de datos, 40 casos, SQL de referencia, validador, *system prompt*, límite de filas |

### 4.2 Enfoques

| Enfoque | Contexto entregado al modelo |
|---|---|
| `baseline` (línea base) | Solo la pregunta |
| `schema_basic` | + nombres de tablas y columnas |
| `schema_full` | + tipos, claves, relaciones (FK), descripciones y **reglas de negocio** |
| `schema_fewshot` | + 4 ejemplos pregunta→SQL (distintos de los casos de evaluación) |

La comparación `baseline → schema_basic` contrasta **H1**; `schema_basic → schema_full`, **H2**; `schema_full → schema_fewshot`, **H3**. (La aplicación compara cada enfoque con la línea base; las comparaciones consecutivas se pueden leer de la tabla de precisión y de la matriz por caso.)

### 4.3 Dataset

Base **`ventas_demo`** (tienda de tecnología TecnoAndes, Perú), generada de forma **determinista** (semilla 2025): 6 tablas, 120 clientes, 40 productos, 8 vendedores, 1 500 ventas y 3 610 líneas de detalle (oct 2024 – dic 2025). Incluye situaciones realistas: ventas anuladas/pendientes, clientes sin compras, productos nunca vendidos, un campo personal (`email`) oculto a la IA.

**40 casos** con SQL de referencia ([`CASOS_DE_EVALUACION.md`](CASOS_DE_EVALUACION.md)): 12 fáciles (una tabla), 16 medios (JOIN, agrupaciones, anti-join) y 12 difíciles (subconsultas, CTE, funciones de ventana, varias tablas). Todos los SQL de referencia fueron verificados: pasan el validador y se ejecutan devolviendo filas.

Se incluye adrede la **regla de negocio** «una venta cuenta solo si `estado = 'Completada'`». Está en el contexto de negocio de `schema_full`/`schema_fewshot` y en la descripción de columnas, pero no en la línea base ni en el esquema básico: permite medir el efecto del conocimiento de dominio (H2).

### 4.4 Métricas

| Métrica | Definición |
|---|---|
| **SQL válido** | % de consultas que pasan el validador (tablas/columnas existentes, solo lectura) |
| **Ejecutable** | % que se ejecutan sin error |
| **Precisión de ejecución (principal)** | % cuyo resultado equivale al de la referencia: mismas filas (multiconjunto), ignorando alias y orden; números a 2 decimales; texto sin mayúsculas/espacios; se admiten columnas extra |
| **IC 95 % de Wilson** | Incertidumbre de la precisión |
| **Latencia IA / tokens / costo** | Promedios y totales por enfoque |
| **Δ pareado y McNemar** | Diferencia de precisión vs. línea base y significancia (α = 0,05) |
| **Desglose de errores** | Resultado distinto · error de ejecución · rechazado por validación · sin SQL · error de IA |

### 4.5 Procedimiento

1. Instalar la base de ejemplo y sincronizar el esquema (`querybi:install-demo`).
2. Fijar el modelo y la temperatura (0) en `.env`.
3. Ejecutar el experimento (interfaz o `querybi:experiment 1`): para cada caso y enfoque se construye el *prompt*, se llama a la IA, se valida, se ejecuta y se compara con la referencia.
4. Calcular métricas y pruebas (`querybi:experiment-report`).
5. Exportar CSV y paquete de reproducibilidad JSON y archivarlos con el informe.

### 4.6 Registro para reproducir

Cada ejecución guarda: *prompt* completo, respuesta cruda, modelo, temperatura, hash del esquema, SQL generado/normalizado, resultado de validación, tipo de error, tiempos, tokens y costo. El **paquete JSON** reúne además el esquema, los casos y las métricas.

## 5. Resultados _(completar tras ejecutar)_

Pegue aquí la salida de `php artisan querybi:experiment-report 1`. Estructura esperada:

**Tabla 1.** Métricas por enfoque *(n, % válido, % ejecutable, precisión con IC 95 %, latencia, tokens, costo)*.
**Tabla 2.** Precisión por dificultad.
**Tabla 3.** Tipos de resultado (desglose de errores).
**Tabla 4.** Comparación pareada contra la línea base (McNemar).
**Figuras.** Capturas de los gráficos de la pantalla del experimento (embudo, precisión por dificultad, tipos de resultado).
**Análisis cualitativo.** Revise en el detalle de cada caso (clic en ✓/✗) 5–8 errores representativos y clasifíquelos (p. ej. *olvidó filtrar por estado*, *eligió mal el JOIN*, *alias/columna equivocada*, *agregó un filtro no pedido*).

## 6. Discusión _(guía de redacción)_

- **H1.** Compare línea base vs. `schema_basic`. Sin esquema se espera que casi todo falle en validación (nombres de tablas inventados). Si la diferencia es grande y significativa, H1 se sostiene; indique el Δ en puntos porcentuales y su IC.
- **H2.** Compare `schema_basic` vs. `schema_full`. Las consultas afectadas por la regla de `estado = 'Completada'` y por valores permitidos de columnas (`segmento`, `metodo_pago`) son las candidatas a mejorar. Si no hay mejora, discútalo (¿el modelo ya infiere la regla?, ¿el tamaño de muestra es insuficiente?).
- **H3.** Compare `schema_full` vs. `schema_fewshot` por dificultad. Con pocos casos el contraste tiene baja potencia: reporte el resultado sin sobreinterpretarlo.
- **Costo-beneficio.** Relacione la ganancia de precisión con el aumento de tokens/latencia/costo.
- **Rol del validador.** Cuente cuántos SQL peligrosos o inválidos evitó que llegaran a ejecutarse.
- **Utilidad práctica.** Contraste la precisión medida con la valoración 👍/👎 de usuarios reales (Reportes → Calidad percibida), si recolectó datos.

## 7. Amenazas a la validez

| Tipo | Amenaza | Mitigación / comentario |
|---|---|---|
| Interna | No determinismo del LLM aun con temperatura 0 | Se guardan todas las respuestas; se puede repetir y comparar |
| Interna | Fuga de datos: ejemplos few-shot parecidos a los casos | Ejemplos diseñados distintos de los 40 casos |
| Interna | Ambigüedad de algunas preguntas (p. ej. «ventas») | Regla de negocio explícita en el contexto; las preguntas que la necesitan se leen como parte del diseño (H2) |
| Constructo | *Execution accuracy* puede dar falsos positivos (coincidencia casual) o falsos negativos (formato distinto) | Comparador tolerante a alias/orden; revisión cualitativa de discrepancias |
| Externa | Una sola base, un dominio, un idioma y un modelo | Generalizar con cautela; repetir con otros modelos/bases |
| Estadística | n = 40: IC amplios y baja potencia | Se reportan IC de Wilson y se usa prueba pareada |

## 8. Conclusiones _(completar)_

Plantilla: (1) respuesta a la pregunta de investigación con las cifras clave; (2) estado de cada hipótesis (H1–H3: sostenida / no sostenida / inconcluyente); (3) recomendaciones de diseño para el producto (qué contexto incluir por defecto); (4) limitaciones; (5) trabajo futuro (más modelos, RAG sobre esquemas grandes, autocorrección con el mensaje de error, bases con cientos de tablas).

## 9. Reproducibilidad

Código: repositorio del proyecto · Datos: `DemoDataset` (semilla 2025) · Casos: `DemoCases` · Configuración: `.env` (modelo, temperatura) · Evidencia: CSV y JSON exportados por la aplicación.

## Referencias _(verifique y complete en el formato de su curso)_

- Yu, T. et al. (2018). *Spider: A Large-Scale Human-Labeled Dataset for Complex and Cross-Domain Semantic Parsing and Text-to-SQL Task.* EMNLP.
- Li, J. et al. (2023). *Can LLM Already Serve as A Database Interface? A Big Bench for Large-Scale Database Grounded Text-to-SQLs (BIRD).* NeurIPS.
- McNemar, Q. (1947). *Note on the sampling error of the difference between correlated proportions or percentages.* Psychometrika.
- Wilson, E. B. (1927). *Probable inference, the law of succession, and statistical inference.* JASA.
