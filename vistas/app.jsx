import React, { useState as state, useEffect as effect } from "react";
import { createRoot } from "react-dom/client";
import {
  Store,
  LogOut,
  ArrowRight,
  Wallet,
  Coins,
  Scale,
  Check,
  Undo2,
  Download,
  CalendarDays,
  UserRound,
  LockKeyhole,
  ReceiptText,
  Clock3,
  ClipboardCheck,
  RefreshCw,
} from "lucide-react";
import "./style.css";

const money = (n) =>
  n == null
    ? "—"
    : (n < 0 ? "−" : "") +
      "S/ " +
      (Math.abs(n) / 100).toFixed(2).replace(".", ",");
let token = "";
async function api(q = "sesion", data) {
  const r = await fetch(
    "api.php?q=" + q,
    data
      ? {
          method: "POST",
          headers: { "Content-Type": "application/json", "X-CSRF": token },
          body: JSON.stringify(data),
        }
      : {},
  );
  if (!r.ok) throw Error((await r.json()).error);
  if (q.startsWith("resumen")) return r.text();
  const result = await r.json();
  if (result.token) token = result.token;
  return result;
}
function Brand() {
  return (
    <strong className="brand">
      <i>
        <Store size={24} />
      </i>
      Caja Clara
    </strong>
  );
}
function Login({ session }) {
  const [usuario, user] = state("luis"),
    [clave, pass] = state(""),
    [error, fail] = state(""),
    [busy, wait] = state(false);
  async function enter(e) {
    e.preventDefault();
    wait(true);
    try {
      session(await api("sesion", { accion: "entrar", usuario, clave }));
    } catch (e) {
      fail(e.message);
    } finally {
      wait(false);
    }
  }
  return (
    <main className="login">
      <aside>
        <Brand />
        <div>
          <h1>Cierre de caja</h1>
          <p>Control de turnos del minimercado</p>
        </div>
        <img src="tienda.svg" alt="Fachada del minimercado" />
        <small>TIENDAS &nbsp; / &nbsp; Centro y Terminal</small>
      </aside>
      <form onSubmit={enter}>
        <h2>Iniciar sesión</h2>
        <p>Ingresa con tu cuenta para continuar.</p>
        <label>
          Usuario
          <div className="field">
            <UserRound />
            <input
              required
              autoComplete="username"
              value={usuario}
              onChange={(e) => user(e.target.value)}
            />
          </div>
        </label>
        <label>
          Contraseña
          <div className="field">
            <LockKeyhole />
            <input
              required
              type="password"
              autoComplete="current-password"
              value={clave}
              placeholder="Tu contraseña"
              onChange={(e) => pass(e.target.value)}
            />
          </div>
        </label>
        {error && <p role="alert">{error}</p>}
        <button disabled={busy}>
          Ingresar <ArrowRight />
        </button>
        <details open>
          <summary>Cuentas de demostración</summary>
          <p>Elige un usuario para completar los datos.</p>
          <div className="chips">
            {[
              ["luis", "Jefe"],
              ["ana", "Caja"],
              ["rosa", "Auditoría"],
              ["elena", "Jefa"],
              ["omar", "Caja"],
              ["maria", "Auditoría"],
            ].map(([u, r]) => (
              <button
                type="button"
                className="light"
                key={u}
                onClick={() => {
                  user(u);
                  pass("Caja2026!");
                  fail("");
                }}
              >
                {u} · {r}
              </button>
            ))}
          </div>
        </details>
      </form>
    </main>
  );
}
function Report({ cuenta }) {
  const [fecha, date] = state(""),
    [tienda, store] = state(""),
    [html, table] = state(""),
    [error, fail] = state("");
  const params = "&" + new URLSearchParams({ fecha, tienda });
  effect(() => {
    let active = true;
    table("");
    fail("");
    api("resumen" + params)
      .then((x) => active && table(x))
      .catch((e) => active && fail(e.message));
    return () => {
      active = false;
    };
  }, [params]);
  return (
    <>
      <h1>Resumen de cierres</h1>
      <section>
        <div className="filters">
          <label>
            Fecha de turno
            <input
              type="date"
              value={fecha}
              onChange={(e) => date(e.target.value)}
            />
          </label>
          <label>
            Tienda
            <select value={tienda} onChange={(e) => store(e.target.value)}>
              <option value="">Todas las asignadas</option>
              {cuenta.permisos.map((p) => (
                <option key={p.tienda} value={p.tienda}>
                  {p.nombre}
                </option>
              ))}
            </select>
          </label>
          <button
            className="light"
            onClick={() => {
              store("");
              date("");
            }}
          >
            Limpiar
          </button>
          {html && (
            <a className="btn" href={"api.php?q=csv" + params}>
              <Download />
              Exportar CSV
            </a>
          )}
        </div>
        {error && <p role="alert">{error}</p>}
        <div
          className="scroll report"
          dangerouslySetInnerHTML={{ __html: html }}
        />
        {html && !html.includes("<td>20") && (
          <p>No hay cierres para estos filtros.</p>
        )}
      </section>
    </>
  );
}
function Details({ t }) {
  const [tab, setTab] = state(0);
  return (
    <section className="detail">
      <div className="tabs">
        {["Movimientos", "Arqueos", "Historial"].map((x, i) => (
          <button
            key={i}
            className={tab === i ? "on" : ""}
            onClick={() => setTab(i)}
          >
            {x}
          </button>
        ))}
      </div>
      {tab === 0 && (
        <>
          <div className="row">
            <span>Fondo inicial</span>
            <b>{money(t.fondo)}</b>
          </div>
          <div className="scroll">
            <table>
              <thead>
                <tr>
                  {["Comprobante", "Tipo", "Medio", "Importe"].map((x) => (
                    <th key={x}>{x}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {t.mov.map((m) => (
                  <tr key={m.serie + m.numero}>
                    <td>
                      {m.serie}-{m.numero}
                    </td>
                    <td>{m.tipo}</td>
                    <td>{m.medio}</td>
                    <td>
                      {money(m.tipo === "Venta" ? m.importe : -m.importe)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="row">
            <b>Ventas totales</b>
            <b>{money(Object.values(t.ventas).reduce((a, b) => a + b, 0))}</b>
          </div>
          {Object.entries(t.ventas).map(([medio, v]) => (
            <div key={medio} className="row sub">
              <span>{medio}</span>
              {money(v)}
            </div>
          ))}
          <p className="note">
            Solo los movimientos en efectivo modifican el saldo esperado.
          </p>
        </>
      )}
      {tab === 1 &&
        (t.arqueos.length ? (
          t.arqueos.map((a) => (
            <details key={a.version} open>
              <summary>
                Versión {a.version} · {money(a.contado)}
              </summary>
              <p>{a.creado}</p>
              {a.lineas.map((l) => (
                <div className="row" key={l.valor}>
                  {money(l.valor)} × {l.cantidad}
                  <b>{money(l.valor * l.cantidad)}</b>
                </div>
              ))}
            </details>
          ))
        ) : (
          <p>Aún no se enviaron conteos.</p>
        ))}
      {tab === 2 &&
        (t.historial.length ? (
          t.historial.map((h) => (
            <article key={h.id}>
              <b>
                {h.accion} · {h.nombre}
              </b>
              <p>
                Versión {h.version} · {h.instante}
              </p>
              {h.motivo}
            </article>
          ))
        ) : (
          <p>Sin acciones registradas.</p>
        ))}
    </section>
  );
}
function Action({ t, update }) {
  const [motivo, reason] = state(""),
    [lineas, count] = state(Object.fromEntries(t.valores.map((v) => [v, 0]))),
    [error, fail] = state(""),
    [busy, wait] = state(false);
  const excede = Math.abs(t.diferencia) > t.limite;
  async function send(accion) {
    wait(true);
    fail("");
    try {
      update(
        await api("detalle", {
          accion,
          codigo: t.codigo,
          version: t.version,
          motivo,
          lineas,
        }),
      );
    } catch (e) {
      fail(e.message);
    } finally {
      wait(false);
    }
  }
  if (t.cierre)
    return (
      <section>
        <h2>
          <ClipboardCheck />
          {t.cierre.resultado}
        </h2>
        <p>
          {t.historial[0].nombre} · {t.cierre.instante}
        </p>
        {t.cierre.motivo}
      </section>
    );
  const jefe = t.rol === "Jefe de tienda",
    abierto = t.estado === "Abierto";
  const total = t.valores.reduce((s, v) => s + v * lineas[v], 0);
  return (
    <section className="action">
      <h2>
        <ClipboardCheck />
        {abierto ? "Conteo de efectivo" : "Revisión del arqueo"}
      </h2>
      {abierto && t.historial[0] && (
        <p className="warning">
          Devuelto por {t.historial[0].nombre} · {t.historial[0].motivo}
        </p>
      )}
      {abierto ? (
        jefe ? (
          <p>En espera del conteo de {t.cajeroNombre}.</p>
        ) : (
          <>
            <p>Ingresa la cantidad por denominación.</p>
            <div className="counts">
              {t.valores.map((v) => (
                <label key={v}>
                  {money(v)}
                  <input
                    aria-label={money(v)}
                    type="number"
                    min="0"
                    max="9999"
                    value={lineas[v] || ""}
                    placeholder="0"
                    onChange={(e) =>
                      count({ ...lineas, [v]: Number(e.target.value) })
                    }
                  />
                </label>
              ))}
            </div>
            <div className="row">
              Total contado<b>{money(total)}</b>
            </div>
            <button disabled={busy} onClick={() => send("enviar")}>
              Enviar arqueo <ArrowRight />
            </button>
          </>
        )
      ) : (
        <>
          {t.arqueos[0].lineas.map((l) => (
            <div className="row" key={l.valor}>
              <span>
                {money(l.valor)} × {l.cantidad}
              </span>
              <b>{money(l.valor * l.cantidad)}</b>
            </div>
          ))}
          <p className={excede ? "warning" : "note"}>
            Tolerancia de ± {money(t.limite)}.{" "}
            {excede
              ? "Se requiere un nuevo conteo."
              : t.diferencia
                ? "La diferencia requiere una explicación."
                : "El conteo coincide."}
          </p>
          {jefe ? (
            <>
              <label>
                Motivo
                <textarea
                  maxLength="500"
                  rows="3"
                  value={motivo}
                  placeholder="Explica la diferencia o la devolución"
                  onChange={(e) => reason(e.target.value)}
                />
              </label>
              <button disabled={busy || excede} onClick={() => send("cerrar")}>
                <Check />
                Confirmar cierre
              </button>
              <button
                className="light"
                disabled={busy}
                onClick={() => send("devolver")}
              >
                <Undo2 />
                Devolver conteo
              </button>
            </>
          ) : (
            <p>En espera de la revisión del jefe de tienda.</p>
          )}
        </>
      )}
      {error && <p role="alert">{error}</p>}
    </section>
  );
}
function Turno({ cuenta }) {
  const [codigo, select] = state(cuenta.turnos[0]?.codigo),
    [t, update] = state(null),
    [error, fail] = state("");
  function load() {
    fail("");
    update(null);
    if (codigo)
      api("detalle&codigo=" + encodeURIComponent(codigo))
        .then(update)
        .catch((e) => fail(e.message));
  }
  effect(load, [codigo]);
  if (!codigo) return <p>No tienes turnos asignados.</p>;
  if (!t) return <p>{error || "Consultando turno…"}</p>;
  return (
    <>
      <div className="title">
        <h1>Cierre de caja</h1>
        <span className={"badge " + t.estado.split(" ")[0]}>{t.estado}</span>
        <select
          aria-label="Turno"
          value={codigo}
          onChange={(e) => select(e.target.value)}
        >
          {cuenta.turnos.map((x) => (
            <option key={x.codigo} value={x.codigo}>
              Turno {x.codigo}
            </option>
          ))}
        </select>
        <button className="light" title="Actualizar" onClick={load}>
          <RefreshCw />
        </button>
      </div>
      <div className="meta">
        <Store />
        {t.tiendaNombre}
        <CalendarDays />
        {t.fecha.split("-").reverse().join("/")}
        <UserRound />
        {t.cajeroNombre}
      </div>
      <div className="metrics">
        {[
          [Wallet, "Efectivo esperado", t.esperado],
          [Coins, "Efectivo contado", t.contado],
          [Scale, "Diferencia", t.diferencia],
        ].map(([Icon, label, n], i) => (
          <section key={i}>
            <i>
              <Icon />
            </i>
            {label}
            <strong className={i === 2 && n < 0 ? "red" : ""}>
              {money(n)}
            </strong>
          </section>
        ))}
      </div>
      <div className="grid">
        <Details t={t} />
        <Action t={t} key={t.codigo + t.estado + t.version} update={update} />
      </div>
    </>
  );
}
function App() {
  const [s, session] = state(),
    [error, fail] = state("");
  effect(() => {
    api()
      .then(session)
      .catch((e) => fail(e.message));
  }, []);
  if (error) return <main role="alert">{error}</main>;
  if (!s) return null;
  const c = s.cuenta;
  if (!c) return <Login session={session} />;
  return (
    <>
      <header>
        <nav>
          <Brand />
          <div className="profile">
            <b>{c.nombre}</b>
            <small>{c.permisos[0]?.rol}</small>
          </div>
          <button
            title="Cerrar sesión"
            className="light"
            onClick={() =>
              api("sesion", { accion: "salir" })
                .then(session)
                .catch(() => location.reload())
            }
          >
            <LogOut />
          </button>
        </nav>
      </header>
      <main>
        {c.permisos[0]?.rol === "Auditoría" ? (
          <Report cuenta={c} />
        ) : (
          <Turno cuenta={c} />
        )}
      </main>
    </>
  );
}
createRoot(document.querySelector("#root")).render(<App />);
