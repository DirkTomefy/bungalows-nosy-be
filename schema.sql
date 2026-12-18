PRAGMA foreign_keys = ON;

CREATE TABLE bungalow (
    id        INTEGER PRIMARY KEY,
    nom       TEXT    NOT NULL,
    capacite  INTEGER NOT NULL CHECK (capacite > 0),
    prix_base INTEGER NOT NULL CHECK (prix_base > 0)   -- en ariary, par nuit
);

-- Période de fermeture : nuits de `debut` (inclus) à `fin` (exclu).
-- `fin` est donc le premier jour où une arrivée redevient possible.
CREATE TABLE fermeture (
    id          INTEGER PRIMARY KEY,
    id_bungalow INTEGER NOT NULL REFERENCES bungalow(id),
    debut       TEXT NOT NULL,
    fin         TEXT NOT NULL,
    motif       TEXT,
    CHECK (fin > debut)
);

CREATE TABLE reservation (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_bungalow   INTEGER NOT NULL REFERENCES bungalow(id),
    nom_client    TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    arrivee       TEXT    NOT NULL,
    depart        TEXT    NOT NULL,
    adultes       INTEGER NOT NULL CHECK (adultes >= 1),
    enfants       INTEGER NOT NULL DEFAULT 0 CHECK (enfants >= 0),
    statut        TEXT    NOT NULL DEFAULT 'CONFIRMEE' CHECK (statut IN ('CONFIRMEE','ANNULEE')),
    net           INTEGER NOT NULL,          -- nuits après remise (hors taxe)
    taxe          INTEGER NOT NULL,          -- taxe de séjour, payée sur place
    verse         INTEGER NOT NULL,          -- somme déjà versée en ligne
    penalite      INTEGER,                   -- renseignée à l'annulation
    remboursement INTEGER,                   -- renseigné à l'annulation
    cree_le       TEXT    NOT NULL,
    annulee_le    TEXT,
    CHECK (depart > arrivee)
);


CREATE TABLE remise_duree (
    min_nuits   INTEGER PRIMARY KEY CHECK (min_nuits > 0),
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100)
);

CREATE TABLE remise_fidelite (
    min_sejours INTEGER PRIMARY KEY CHECK (min_sejours > 0),
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100)
);

CREATE INDEX idx_reservation_bungalow ON reservation(id_bungalow, arrivee, depart);


CREATE TABLE saison (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT    NOT NULL CHECK (nom IN ('HAUTE','MOYENNE','BASSE')),
    debut       TEXT    NOT NULL,   -- 'MM-JJ', inclus
    fin         TEXT    NOT NULL,   -- 'MM-JJ', inclus
    pourcentage INTEGER NOT NULL CHECK (pourcentage > 0),
    CHECK (debut <= fin)
);

CREATE TABLE majoration_jour (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    jour        TEXT NOT NULL UNIQUE CHECK (
        jour IN (
            'LUNDI', 'MARDI', 'MERCREDI',
            'JEUDI', 'VENDREDI', 'SAMEDI', 'DIMANCHE'
        )
    ),
    pourcentage INTEGER NOT NULL CHECK (pourcentage > 0)
);

CREATE TABLE sejour_minimal (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    raison      TEXT    NOT NULL,
    debut       TEXT    NOT NULL,   -- 'MM-JJ', inclus
    fin         TEXT    NOT NULL,   -- 'MM-JJ', inclus
    nuits_min   INTEGER NOT NULL CHECK (nuits_min >= 1),
    CHECK (debut <= fin)
);

CREATE TABLE bareme_penalite (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    haute_saison INTEGER NOT NULL CHECK (haute_saison IN (0, 1)),  -- arrivée en haute saison ?
    jours_min    INTEGER,          -- NULL = pas de limite basse (arrivée dépassée incluse)
    jours_max    INTEGER,          -- NULL = pas de limite haute
    pourcentage  INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    CHECK (jours_min IS NULL OR jours_max IS NULL OR jours_max >= jours_min)
);

CREATE TABLE penalite (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation  INTEGER NOT NULL UNIQUE REFERENCES reservation(id),
    date_annulation TEXT    NOT NULL,       -- 'AAAA-MM-JJ'
    jours_avant     INTEGER NOT NULL,       -- jours entre annulation et arrivée
    pourcentage     INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    net             INTEGER NOT NULL,       -- net de la réservation au moment de l'annulation
    montant         INTEGER NOT NULL CHECK (montant >= 0),       -- round(net × pourcentage / 100)
    verse           INTEGER NOT NULL CHECK (verse >= 0),         -- déjà versé en ligne
    remboursement   INTEGER NOT NULL CHECK (remboursement >= 0), -- max(0, verse − montant)
    reste_du        INTEGER NOT NULL CHECK (reste_du >= 0)       -- max(0, montant − verse)
);

CREATE TABLE taxe_sejour (
    id                 INTEGER PRIMARY KEY CHECK (id = 1),
    montant_par_adulte INTEGER NOT NULL CHECK (montant_par_adulte >= 0),
    max_nuits          INTEGER NOT NULL CHECK (max_nuits > 0)
);

CREATE TABLE acompte (
    id          INTEGER PRIMARY KEY CHECK (id = 1),
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    arrondi     INTEGER NOT NULL CHECK (arrondi > 0),
    delai_jours INTEGER NOT NULL CHECK (delai_jours >= 0)
);