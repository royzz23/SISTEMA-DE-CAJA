CREATE PROCEDURE resumen(IN auditor INT, IN dia DATE, IN local_id INT)
SQL SECURITY INVOKER
SELECT t.fecha, s.nombre AS tienda, COUNT(*) AS cerrados,
 SUM(GREATEST(-c.diferencia,0)) AS faltantes, SUM(GREATEST(c.diferencia,0)) AS sobrantes
FROM cierres c JOIN turnos t ON t.codigo=c.turno JOIN tiendas s ON s.id=t.tienda
JOIN permisos p ON p.tienda=s.id AND p.cuenta=auditor AND p.rol='Auditoría'
WHERE (dia IS NULL OR t.fecha=dia) AND (local_id IS NULL OR s.id=local_id)
GROUP BY t.fecha,s.id,s.nombre ORDER BY t.fecha DESC,s.nombre;
