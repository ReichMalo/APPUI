import { useEffect, useRef, useState, type ReactNode } from "react";
import {
  ACESFilmicToneMapping,
  DirectionalLight,
  Group,
  HemisphereLight,
  IcosahedronGeometry,
  Mesh,
  MeshBasicMaterial,
  MeshPhysicalMaterial,
  OctahedronGeometry,
  PerspectiveCamera,
  PointLight,
  Scene,
  SRGBColorSpace,
  TorusGeometry,
  TorusKnotGeometry,
  WebGLRenderer,
  type Material,
} from "three";

type View = "discover" | "components" | "battles" | "studio";

const components = [
  {
    id: "C-024",
    name: "Select menu",
    type: "Navigation",
    author: "nox",
    tone: "acid",
    votes: 84,
  },
  {
    id: "C-023",
    name: "Pricing switch",
    type: "Input",
    author: "malo",
    tone: "violet",
    votes: 61,
  },
  {
    id: "C-022",
    name: "Command palette",
    type: "Overlay",
    author: "sacha",
    tone: "blue",
    votes: 47,
  },
];

function Arrow() {
  return <span aria-hidden="true">↗</span>;
}

function Button({
  children,
  variant = "primary",
  onClick,
  type = "button",
}: {
  children: ReactNode;
  variant?: "primary" | "secondary" | "quiet" | "danger";
  onClick?: () => void;
  type?: "button" | "submit";
}) {
  return (
    <button type={type} onClick={onClick} className={`btn btn--${variant}`}>
      {children}
    </button>
  );
}

function Eyebrow({ children }: { children: ReactNode }) {
  return <p className="eyebrow">{children}</p>;
}

function TorusScene() {
  const mountRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const mount = mountRef.current;
    if (!mount) return;

    const scene = new Scene();
    const camera = new PerspectiveCamera(32, 1, 0.1, 100);
    camera.position.set(0, 0, 7.5);

    const renderer = new WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.1;
    mount.appendChild(renderer.domElement);

    const group = new Group();
    group.rotation.set(-0.25, 0.3, -0.2);
    group.scale.setScalar(0.74);
    scene.add(group);

    const knot = new Mesh(
      new TorusKnotGeometry(1.55, 0.42, 220, 32, 2, 3),
      new MeshPhysicalMaterial({
        color: "#6258d8",
        metalness: 0.08,
        roughness: 0.26,
        clearcoat: 0.8,
        clearcoatRoughness: 0.2,
      }),
    );
    group.add(knot);

    const orbit = new Mesh(
      new TorusGeometry(2.1, 0.035, 12, 160),
      new MeshBasicMaterial({ color: "#e56f51" }),
    );
    orbit.rotation.set(1.1, 0.4, 0.35);
    group.add(orbit);

    const ambient = new HemisphereLight("#fffaf0", "#34305f", 2.8);
    const key = new DirectionalLight("#ffffff", 5);
    key.position.set(4, 4, 6);
    const rim = new PointLight("#ff8c70", 18, 10);
    rim.position.set(-3, -1, 3);
    scene.add(ambient, key, rim);

    let pointerX = 0;
    let pointerY = 0;
    let frame = 0;

    const resize = () => {
      const { width, height } = mount.getBoundingClientRect();
      renderer.setSize(width, height, false);
      camera.aspect = width / Math.max(height, 1);
      camera.updateProjectionMatrix();
    };

    const handlePointer = (event: PointerEvent) => {
      const bounds = mount.getBoundingClientRect();
      pointerX = ((event.clientX - bounds.left) / bounds.width - 0.5) * 0.5;
      pointerY = ((event.clientY - bounds.top) / bounds.height - 0.5) * 0.35;
    };

    const animate = () => {
      frame = requestAnimationFrame(animate);
      group.rotation.y += 0.0022;
      group.rotation.x += (pointerY - group.rotation.x - 0.25) * 0.025;
      group.rotation.z += (pointerX - group.rotation.z - 0.2) * 0.025;
      renderer.render(scene, camera);
    };

    resize();
    animate();
    const observer = new ResizeObserver(resize);
    observer.observe(mount);
    mount.addEventListener("pointermove", handlePointer);

    return () => {
      cancelAnimationFrame(frame);
      observer.disconnect();
      mount.removeEventListener("pointermove", handlePointer);
      knot.geometry.dispose();
      (knot.material as Material).dispose();
      orbit.geometry.dispose();
      (orbit.material as Material).dispose();
      renderer.dispose();
      renderer.domElement.remove();
    };
  }, []);

  return (
    <div className="torus-stage" aria-label="Sculpture abstraite animée en trois dimensions">
      <div className="torus-stage__canvas" ref={mountRef} />
    </div>
  );
}

function BackgroundScene() {
  const mountRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const mount = mountRef.current;
    if (!mount) return;

    const scene = new Scene();
    const camera = new PerspectiveCamera(38, 1, 0.1, 100);
    camera.position.z = 10;

    const renderer = new WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.setClearColor(0x000000, 0);
    mount.appendChild(renderer.domElement);

    const materials = [
      new MeshPhysicalMaterial({
        color: "#675ad9",
        transparent: true,
        opacity: 0.16,
        roughness: 0.5,
        metalness: 0.04,
      }),
      new MeshPhysicalMaterial({
        color: "#e36f53",
        transparent: true,
        opacity: 0.12,
        roughness: 0.55,
      }),
      new MeshBasicMaterial({
        color: "#675ad9",
        transparent: true,
        opacity: 0.14,
        wireframe: true,
      }),
    ];
    const geometries = [
      new IcosahedronGeometry(0.8, 1),
      new OctahedronGeometry(0.68, 0),
      new TorusGeometry(0.72, 0.16, 16, 80),
    ];
    const shapes = [
      new Mesh(geometries[0], materials[0]),
      new Mesh(geometries[1], materials[1]),
      new Mesh(geometries[2], materials[2]),
      new Mesh(geometries[0], materials[2]),
    ];
    const layout = [
      { x: -4.4, y: 2.8, scale: 1.2, speed: 0.0012 },
      { x: 4.7, y: 0.9, scale: 0.72, speed: 0.0017 },
      { x: -4.8, y: -2.9, scale: 0.85, speed: 0.0014 },
      { x: 4.3, y: -3.4, scale: 0.55, speed: 0.0019 },
    ];

    shapes.forEach((shape, index) => {
      const item = layout[index];
      shape.position.set(item.x, item.y, index % 2 === 0 ? -0.5 : 0);
      shape.scale.setScalar(item.scale);
      shape.rotation.set(index * 0.4, index * 0.7, index * 0.2);
      scene.add(shape);
    });

    const light = new DirectionalLight("#fffaf4", 4);
    light.position.set(3, 4, 6);
    scene.add(new HemisphereLight("#ffffff", "#7770b9", 2.2), light);

    let scrollY = window.scrollY;
    let frame = 0;
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const handleScroll = () => {
      scrollY = window.scrollY;
    };
    const resize = () => {
      renderer.setSize(window.innerWidth, window.innerHeight, false);
      camera.aspect = window.innerWidth / Math.max(window.innerHeight, 1);
      camera.updateProjectionMatrix();
      shapes.forEach((shape, index) => {
        const originalX = layout[index].x;
        shape.position.x =
          window.innerWidth < 700 ? Math.sign(originalX) * (1.7 + index * 0.12) : originalX;
      });
    };
    const animate = () => {
      frame = requestAnimationFrame(animate);
      shapes.forEach((shape, index) => {
        const item = layout[index];
        const travel = (scrollY * item.speed) % 8;
        shape.position.y = ((item.y + travel + 4) % 8) - 4;
        if (!reduceMotion) {
          shape.rotation.x += 0.0007 + index * 0.0002;
          shape.rotation.y += 0.001 + index * 0.00015;
        }
      });
      renderer.render(scene, camera);
    };

    resize();
    animate();
    window.addEventListener("resize", resize);
    window.addEventListener("scroll", handleScroll, { passive: true });

    return () => {
      cancelAnimationFrame(frame);
      window.removeEventListener("resize", resize);
      window.removeEventListener("scroll", handleScroll);
      geometries.forEach((geometry) => geometry.dispose());
      materials.forEach((material) => material.dispose());
      renderer.dispose();
      renderer.domElement.remove();
    };
  }, []);

  return <div className="background-scene" ref={mountRef} aria-hidden="true" />;
}

function Header({ view, setView }: { view: View; setView: (view: View) => void }) {
  const items: Array<[View, string]> = [
    ["discover", "Découvrir"],
    ["components", "Composants"],
    ["battles", "Battles"],
    ["studio", "Studio"],
  ];

  return (
    <header className="topbar">
      <button className="brand" onClick={() => setView("discover")} aria-label="Retour à l'accueil">
        <span className="brand__mark">A</span>
        <span>appui</span>
      </button>
      <nav className="nav" aria-label="Navigation principale">
        {items.map(([key, label]) => (
          <button
            key={key}
            className={view === key ? "nav__item nav__item--active" : "nav__item"}
            onClick={() => setView(key)}
          >
            {label}
          </button>
        ))}
      </nav>
      <div className="account">
        <span className="live-dot" />
        <span className="account__name">Malo</span>
        <span className="account__key">⌄</span>
      </div>
    </header>
  );
}

function ComponentPreview({ tone, compact = false }: { tone: string; compact?: boolean }) {
  return (
    <div className={`preview preview--${tone} ${compact ? "preview--compact" : ""}`}>
      {tone === "acid" && (
        <div className="demo-menu">
          <span className="demo-menu__label">Workspace</span>
          <strong>Acme studio</strong>
          <span className="demo-menu__chevron">⌄</span>
        </div>
      )}
      {tone === "violet" && (
        <div className="demo-pricing">
          <span>Monthly</span>
          <span className="demo-toggle">
            <i />
          </span>
          <strong>Yearly</strong>
        </div>
      )}
      {tone === "blue" && (
        <div className="demo-command">
          <span className="demo-command__key">/</span>
          <span>Search commands...</span>
          <kbd>⌘ K</kbd>
        </div>
      )}
    </div>
  );
}

function ComponentCard({
  item,
  onOpen,
}: {
  item: (typeof components)[number];
  onOpen: () => void;
}) {
  return (
    <article className="component-card">
      <div className="component-card__meta">
        <span>{item.id}</span>
        <span>{item.type}</span>
      </div>
      <ComponentPreview tone={item.tone} />
      <div className="component-card__content">
        <div>
          <h3>{item.name}</h3>
          <p>par @{item.author}</p>
        </div>
        <button className="open-link" onClick={onOpen} aria-label={`Voir ${item.name}`}>
          <span>{item.votes}</span>
          <Arrow />
        </button>
      </div>
    </article>
  );
}

function Discover({
  setView,
  openComponent,
}: {
  setView: (view: View) => void;
  openComponent: (tone: string) => void;
}) {
  return (
    <>
      <main>
        <section className="hero shell">
          <div className="hero__copy">
            <Eyebrow>UI battles & open components</Eyebrow>
            <h1>
              Le terrain de jeu
              <span>des interfaces.</span>
            </h1>
            <p>Publiez vos composants HTML/CSS et mesurez votre code à celui de la communauté.</p>
            <div className="button-row">
              <Button onClick={() => setView("battles")}>Rejoindre une battle</Button>
              <Button variant="secondary" onClick={() => setView("components")}>
                Explorer
              </Button>
            </div>
          </div>
          <TorusScene />
          <div className="hero__index">01—04</div>
        </section>
        <section className="section shell">
          <header className="section-heading">
            <div>
              <Eyebrow>Sélection récente</Eyebrow>
              <h2>Le feed, sans bruit.</h2>
            </div>
            <button className="text-link" onClick={() => setView("components")}>
              Tout voir <Arrow />
            </button>
          </header>
          <div className="component-grid">
            {components.map((item) => (
              <ComponentCard key={item.id} item={item} onOpen={() => openComponent(item.tone)} />
            ))}
          </div>
        </section>
        <section className="battle-promo">
          <div className="shell battle-promo__inner">
            <div className="battle-promo__copy">
              <Eyebrow>Battle ouverte · 08 min</Eyebrow>
              <h2>Un brief. Une contrainte. Votre meilleur code.</h2>
              <Button onClick={() => setView("battles")}>Entrer dans l’arène</Button>
            </div>
            <BattleBoard />
          </div>
        </section>
      </main>
    </>
  );
}

function BattleBoard() {
  return (
    <div className="battle-board">
      <div className="battle-board__top">
        <span>Battle #118</span>
        <strong>07:42</strong>
      </div>
      <div className="battle-board__brief">
        <div>
          <span>Composant</span>
          <strong>Dropdown</strong>
        </div>
        <div>
          <span>Style</span>
          <strong>Brutal minimal</strong>
        </div>
        <div>
          <span>Contrainte</span>
          <strong>Sans JS</strong>
        </div>
      </div>
      <div className="battle-board__status">
        <span className="live-dot" />
        12 designers codent en direct
      </div>
    </div>
  );
}

function ComponentsView({ openComponent }: { openComponent: (tone: string) => void }) {
  const [filter, setFilter] = useState("Tous");
  const filters = ["Tous", "Navigation", "Input", "Overlay"];
  return (
    <main className="page shell">
      <section className="page-title">
        <div>
          <Eyebrow>Catalogue public · 128 entrées</Eyebrow>
          <h1>Composants</h1>
        </div>
        <div className="search">
          <span>/</span>
          <input aria-label="Rechercher" placeholder="Nom, tag ou auteur" />
          <kbd>⌘ K</kbd>
        </div>
      </section>
      <div className="toolbar">
        <div className="filters" aria-label="Filtrer par type">
          {filters.map((item) => (
            <button
              key={item}
              className={filter === item ? "filter filter--active" : "filter"}
              onClick={() => setFilter(item)}
            >
              {item}
            </button>
          ))}
        </div>
        <span className="result-count">03 résultats</span>
      </div>
      <section className="component-grid component-grid--catalog">
        {components
          .filter((item) => filter === "Tous" || item.type === filter)
          .map((item) => (
            <ComponentCard key={item.id} item={item} onOpen={() => openComponent(item.tone)} />
          ))}
      </section>
      <div className="load-more">
        <Button variant="secondary">Charger la suite</Button>
      </div>
    </main>
  );
}

function BattleView() {
  const [joined, setJoined] = useState(false);
  return (
    <main>
      <section className="battle-hero">
        <div className="shell battle-hero__inner">
          <div>
            <Eyebrow>Arène live</Eyebrow>
            <h1>Battle lobby</h1>
            <p>Rejoignez une partie ou lancez votre propre défi.</p>
          </div>
          <ol className="steps">
            <li className="steps__active">Lobby</li>
            <li>Brief</li>
            <li>Code</li>
            <li>Vote</li>
          </ol>
        </div>
      </section>
      <section className="page shell battle-layout">
        <div>
          <div className="list-heading">
            <div>
              <Eyebrow>Salons disponibles</Eyebrow>
              <h2>En cours</h2>
            </div>
            <span className="live-pill">
              <span className="live-dot" /> 2 live
            </span>
          </div>
          <article className="arena-row">
            <div className="arena-row__number">118</div>
            <div>
              <h3>Dropdown · Brutal minimal</h3>
              <p>12 participants · 07:42 restantes</p>
            </div>
            <Button onClick={() => setJoined(true)}>{joined ? "Rejoint" : "Rejoindre"}</Button>
          </article>
          <article className="arena-row">
            <div className="arena-row__number">117</div>
            <div>
              <h3>Pricing card · Monochrome</h3>
              <p>8 participants · 12:19 restantes</p>
            </div>
            <Button variant="secondary">Observer</Button>
          </article>
        </div>
        <aside className="battle-aside">
          <Eyebrow>Accès privé</Eyebrow>
          <h2>Un code suffit.</h2>
          <label className="field">
            <span>Code de l’arène</span>
            <input placeholder="EX : R4D8K2" />
          </label>
          <Button>Rejoindre par code</Button>
          <div className="aside-rule" />
          <Eyebrow>Nouvelle partie</Eyebrow>
          <p>Créez une arène et invitez jusqu’à 8 personnes.</p>
          <Button variant="secondary">Créer une arène</Button>
        </aside>
      </section>
    </main>
  );
}

function StudioView() {
  const [saved, setSaved] = useState(false);
  return (
    <main className="page shell">
      <section className="page-title page-title--studio">
        <div>
          <Eyebrow>Espace créateur</Eyebrow>
          <h1>Bonjour, Malo.</h1>
          <p>Vos créations, versions et résultats au même endroit.</p>
        </div>
        <Button>Publier un composant</Button>
      </section>
      <section className="studio-grid">
        <aside className="profile-panel">
          <div className="profile">
            <div className="avatar">M</div>
            <div>
              <strong>Malo Reich</strong>
              <span>malo@appui.dev</span>
            </div>
          </div>
          <dl className="stats">
            <div>
              <dt>Composants</dt>
              <dd>12</dd>
            </div>
            <div>
              <dt>Battles</dt>
              <dd>34</dd>
            </div>
            <div>
              <dt>Victoires</dt>
              <dd>08</dd>
            </div>
          </dl>
          <nav className="side-nav">
            <button className="side-nav__active">Vue d’ensemble</button>
            <button>Mes composants</button>
            <button>Paramètres</button>
          </nav>
        </aside>
        <div className="studio-main">
          <section className="panel">
            <header className="panel__heading">
              <div>
                <Eyebrow>Derniers projets</Eyebrow>
                <h2>Vos composants</h2>
              </div>
              <button className="text-link">
                Tout voir <Arrow />
              </button>
            </header>
            <div className="project-row">
              <span>01</span>
              <strong>Pricing switch</strong>
              <span>Input</span>
              <span>Publié</span>
            </div>
            <div className="project-row">
              <span>02</span>
              <strong>Product card</strong>
              <span>Carte</span>
              <span>Brouillon</span>
            </div>
          </section>
          <form
            className="panel form-panel"
            onSubmit={(event) => {
              event.preventDefault();
              setSaved(true);
            }}
          >
            <div>
              <Eyebrow>Sécurité</Eyebrow>
              <h2>Modifier le mot de passe</h2>
            </div>
            <div className="form-grid">
              <label className="field">
                <span>Mot de passe actuel</span>
                <input type="password" placeholder="••••••••" />
              </label>
              <label className="field">
                <span>Nouveau mot de passe</span>
                <input type="password" placeholder="8 caractères minimum" />
              </label>
            </div>
            <Button type="submit">{saved ? "Enregistré" : "Mettre à jour"}</Button>
          </form>
        </div>
      </section>
    </main>
  );
}

function ComponentDetail({ tone, close }: { tone: string; close: () => void }) {
  const [tab, setTab] = useState<"preview" | "code">("preview");
  const code = `<button class="ui-button">\n  Lancer la battle\n</button>`;
  return (
    <div className="modal-backdrop" role="presentation" onMouseDown={close}>
      <div
        className="modal"
        role="dialog"
        aria-modal="true"
        aria-label="Détail du composant"
        onMouseDown={(e) => e.stopPropagation()}
      >
        <header className="modal__top">
          <div>
            <Eyebrow>Composant C-024</Eyebrow>
            <h2>Select menu</h2>
          </div>
          <button className="close" onClick={close}>
            Fermer
          </button>
        </header>
        <div className="tabs">
          <button
            className={tab === "preview" ? "tabs__active" : ""}
            onClick={() => setTab("preview")}
          >
            Aperçu
          </button>
          <button className={tab === "code" ? "tabs__active" : ""} onClick={() => setTab("code")}>
            Code
          </button>
        </div>
        {tab === "preview" ? (
          <ComponentPreview tone={tone} />
        ) : (
          <pre className="code-block">
            <code>{code}</code>
          </pre>
        )}
        <footer className="modal__footer">
          <div>
            <span>Version</span>
            <strong>1.2.0</strong>
          </div>
          <div>
            <span>Licence</span>
            <strong>MIT</strong>
          </div>
          <Button>Copier le code</Button>
        </footer>
      </div>
    </div>
  );
}

function Footer() {
  return (
    <footer className="footer">
      <div className="shell footer__inner">
        <div className="footer__brand">
          <span className="brand__mark">A</span>
          <h2>Des interfaces qui se mesurent au code.</h2>
        </div>
        <div className="footer__links">
          <div>
            <span>Explorer</span>
            <a href="#components">Composants</a>
            <a href="#battles">Battles</a>
          </div>
          <div>
            <span>Appui</span>
            <a href="#about">À propos</a>
            <a href="#rules">Règles</a>
          </div>
        </div>
        <div className="footer__bottom">
          <span>© 2026 Appui</span>
          <span>HTML · CSS · JS</span>
        </div>
      </div>
    </footer>
  );
}

export default function App() {
  const [view, setView] = useState<View>("discover");
  const [detail, setDetail] = useState<string | null>(null);
  const changeView = (next: View) => {
    setView(next);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  return (
    <div className="app">
      <BackgroundScene />
      <Header view={view} setView={changeView} />
      {view === "discover" && <Discover setView={changeView} openComponent={setDetail} />}
      {view === "components" && <ComponentsView openComponent={setDetail} />}
      {view === "battles" && <BattleView />}
      {view === "studio" && <StudioView />}
      <Footer />
      {detail && <ComponentDetail tone={detail} close={() => setDetail(null)} />}
    </div>
  );
}
