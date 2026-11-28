-- Liste de cadeaux — schéma MySQL / MariaDB
-- Importé automatiquement par la page /installation (ou à la main via phpMyAdmin).

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  email         VARCHAR(190) NULL,
  is_admin      TINYINT(1)   NOT NULL DEFAULT 0,
  is_child      TINYINT(1)   NOT NULL DEFAULT 0,
  notify_email  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL,
  last_login_at DATETIME     NULL,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS families (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS family_user (
  family_id INT UNSIGNED NOT NULL,
  user_id   INT UNSIGNED NOT NULL,
  PRIMARY KEY (family_id, user_id),
  KEY ix_family_user_user (user_id),
  CONSTRAINT fk_fu_family FOREIGN KEY (family_id) REFERENCES families (id) ON DELETE CASCADE,
  CONSTRAINT fk_fu_user   FOREIGN KEY (user_id)   REFERENCES users (id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un enfant (sans compte) est géré par un ou plusieurs adultes.
CREATE TABLE IF NOT EXISTS guardians (
  child_id    INT UNSIGNED NOT NULL,
  guardian_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (child_id, guardian_id),
  KEY ix_guardians_guardian (guardian_id),
  CONSTRAINT fk_g_child    FOREIGN KEY (child_id)    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_g_guardian FOREIGN KEY (guardian_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(80) NOT NULL,
  event_date DATE        NOT NULL,
  archived   TINYINT(1)  NOT NULL DEFAULT 0,
  created_at DATETIME    NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- owner_id : la personne à qui le cadeau est destiné.
-- is_secret : idée ajoutée par quelqu'un d'autre, jamais montrée à owner_id.
CREATE TABLE IF NOT EXISTS items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id     INT UNSIGNED  NOT NULL,
  owner_id     INT UNSIGNED  NOT NULL,
  created_by   INT UNSIGNED  NOT NULL,
  title        VARCHAR(200)  NOT NULL,
  description  TEXT          NULL,
  price        DECIMAL(8,2)  NULL,
  url          VARCHAR(2000) NULL,
  shop         VARCHAR(120)  NULL,
  image_url    VARCHAR(2000) NULL,
  priority     TINYINT       NOT NULL DEFAULT 2,
  is_secret    TINYINT(1)    NOT NULL DEFAULT 0,
  group_closed TINYINT(1)    NOT NULL DEFAULT 0,
  deleted_at   DATETIME      NULL,
  created_at   DATETIME      NOT NULL,
  updated_at   DATETIME      NOT NULL,
  KEY ix_items_owner_event (owner_id, event_id),
  CONSTRAINT fk_items_event   FOREIGN KEY (event_id)   REFERENCES events (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_owner   FOREIGN KEY (owner_id)   REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_items_creator FOREIGN KEY (created_by) REFERENCES users (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- kind = full : « je le prends » ; kind = part : participation à un cadeau commun.
CREATE TABLE IF NOT EXISTS reservations (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  kind       ENUM('full','part') NOT NULL DEFAULT 'full',
  amount     DECIMAL(8,2) NULL,
  note       VARCHAR(255) NULL,
  purchased  TINYINT(1)   NOT NULL DEFAULT 0,
  created_at DATETIME     NOT NULL,
  UNIQUE KEY uq_res_item_user (item_id, user_id),
  KEY ix_res_user (user_id),
  CONSTRAINT fk_res_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE,
  CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  message    VARCHAR(500) NOT NULL,
  link       VARCHAR(255) NULL,
  created_at DATETIME     NOT NULL,
  read_at    DATETIME     NULL,
  KEY ix_notif_user (user_id, read_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Liens magiques : seul le hachage du jeton est stocké.
CREATE TABLE IF NOT EXISTS login_tokens (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,
  expires_at DATETIME     NOT NULL,
  used_at    DATETIME     NULL,
  created_at DATETIME     NOT NULL,
  UNIQUE KEY uq_login_token (token_hash),
  KEY ix_login_user (user_id, created_at),
  CONSTRAINT fk_login_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
  token_hash CHAR(64)     NOT NULL PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  expires_at DATETIME     NOT NULL,
  created_at DATETIME     NOT NULL,
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminder_log (
  user_id  INT UNSIGNED NOT NULL,
  event_id INT UNSIGNED NOT NULL,
  kind     VARCHAR(30)  NOT NULL,
  sent_at  DATETIME     NOT NULL,
  PRIMARY KEY (user_id, event_id, kind),
  CONSTRAINT fk_rl_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_rl_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jeu des lutins : succès débloqués, par édition.
CREATE TABLE IF NOT EXISTS achievements (
  user_id     INT UNSIGNED NOT NULL,
  event_id    INT UNSIGNED NOT NULL,
  code        VARCHAR(40)  NOT NULL,
  unlocked_at DATETIME     NOT NULL,
  PRIMARY KEY (user_id, event_id, code),
  CONSTRAINT fk_ach_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_ach_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Calendrier de l'avent : cases ouvertes par chacun.
CREATE TABLE IF NOT EXISTS advent_opens (
  user_id   INT UNSIGNED NOT NULL,
  event_id  INT UNSIGNED NOT NULL,
  day       TINYINT      NOT NULL,
  opened_at DATETIME     NOT NULL,
  PRIMARY KEY (user_id, event_id, day),
  CONSTRAINT fk_ao_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_ao_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Photos et messages ajoutés dans une case. family_id NULL : visible par tout le monde.
CREATE TABLE IF NOT EXISTS advent_entries (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   INT UNSIGNED NOT NULL,
  day        TINYINT      NOT NULL,
  family_id  INT UNSIGNED NULL,
  caption    VARCHAR(500) NULL,
  file       VARCHAR(80)  NULL,
  mime       VARCHAR(40)  NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME     NOT NULL,
  KEY ix_ae_event_day (event_id, day),
  CONSTRAINT fk_ae_event  FOREIGN KEY (event_id)   REFERENCES events (id)   ON DELETE CASCADE,
  CONSTRAINT fk_ae_family FOREIGN KEY (family_id)  REFERENCES families (id) ON DELETE CASCADE,
  CONSTRAINT fk_ae_user   FOREIGN KEY (created_by) REFERENCES users (id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invitations envoyées depuis la gestion des membres (une ligne par envoi).
CREATE TABLE IF NOT EXISTS invitations (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  sent_by INT UNSIGNED NOT NULL,
  sent_at DATETIME     NOT NULL,
  KEY ix_inv_user (user_id, sent_at),
  CONSTRAINT fk_inv_user   FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_inv_sender FOREIGN KEY (sent_by) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Publication des listes : sans ligne (ou published = 0), la liste est un brouillon visible de son seul auteur.
CREATE TABLE IF NOT EXISTS list_status (
  owner_id     INT UNSIGNED NOT NULL,
  event_id     INT UNSIGNED NOT NULL,
  published    TINYINT(1)   NOT NULL DEFAULT 0,
  published_at DATETIME     NULL,
  updated_at   DATETIME     NOT NULL,
  PRIMARY KEY (owner_id, event_id),
  CONSTRAINT fk_ls_owner FOREIGN KEY (owner_id) REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_ls_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Annonce par e-mail de la première publication d'une liste (une seule fois par liste et par édition).
CREATE TABLE IF NOT EXISTS list_announcements (
  owner_id   INT UNSIGNED NOT NULL,
  event_id   INT UNSIGNED NOT NULL,
  sent_by    INT UNSIGNED NOT NULL,
  sent_at    DATETIME     NOT NULL,
  recipients SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (owner_id, event_id),
  CONSTRAINT fk_la_owner FOREIGN KEY (owner_id) REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_la_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE,
  CONSTRAINT fk_la_by    FOREIGN KEY (sent_by)  REFERENCES users (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tirage des stars : chaque participant se voit attribuer au hasard une « star », pour qui il prévoit un plus beau cadeau.
CREATE TABLE IF NOT EXISTS star_draws (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME     NOT NULL,
  UNIQUE KEY uq_star_draw_event (event_id),
  CONSTRAINT fk_sd_event FOREIGN KEY (event_id)   REFERENCES events (id) ON DELETE CASCADE,
  CONSTRAINT fk_sd_user  FOREIGN KEY (created_by) REFERENCES users (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS star_assignments (
  draw_id     INT UNSIGNED NOT NULL,
  giver_id    INT UNSIGNED NOT NULL,
  star_id     INT UNSIGNED NOT NULL,
  mailed_at   DATETIME     NULL,
  revealed_at DATETIME     NULL,
  PRIMARY KEY (draw_id, giver_id),
  UNIQUE KEY uq_sa_star (draw_id, star_id),
  CONSTRAINT fk_sa_draw  FOREIGN KEY (draw_id)  REFERENCES star_draws (id) ON DELETE CASCADE,
  CONSTRAINT fk_sa_giver FOREIGN KEY (giver_id) REFERENCES users (id)      ON DELETE CASCADE,
  CONSTRAINT fk_sa_star  FOREIGN KEY (star_id)  REFERENCES users (id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messagerie : un fil = une question sur une envie (item_id) ou un message général à une personne.
-- owner_id : la personne à qui l'on écrit (pour un enfant, ce sont ses parents qui lisent et répondent).
-- anonymous : le côté « destinataire » ne voit jamais le nom de celui qui a lancé le fil.
CREATE TABLE IF NOT EXISTS threads (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   INT UNSIGNED NOT NULL,
  item_id    INT UNSIGNED NULL,
  owner_id   INT UNSIGNED NOT NULL,
  asker_id   INT UNSIGNED NOT NULL,
  anonymous  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at DATETIME     NOT NULL,
  last_at    DATETIME     NOT NULL,
  KEY ix_threads_owner (owner_id, event_id),
  KEY ix_threads_asker (asker_id, event_id),
  KEY ix_threads_item (item_id),
  CONSTRAINT fk_th_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE,
  CONSTRAINT fk_th_item  FOREIGN KEY (item_id)  REFERENCES items (id)  ON DELETE CASCADE,
  CONSTRAINT fk_th_owner FOREIGN KEY (owner_id) REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_th_asker FOREIGN KEY (asker_id) REFERENCES users (id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id  INT UNSIGNED NOT NULL,
  author_id  INT UNSIGNED NOT NULL,
  body       TEXT         NOT NULL,
  created_at DATETIME     NOT NULL,
  KEY ix_msg_thread (thread_id, created_at),
  CONSTRAINT fk_msg_thread FOREIGN KEY (thread_id) REFERENCES threads (id) ON DELETE CASCADE,
  CONSTRAINT fk_msg_author FOREIGN KEY (author_id) REFERENCES users (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS thread_reads (
  thread_id INT UNSIGNED NOT NULL,
  user_id   INT UNSIGNED NOT NULL,
  read_at   DATETIME     NOT NULL,
  PRIMARY KEY (thread_id, user_id),
  CONSTRAINT fk_tr_thread FOREIGN KEY (thread_id) REFERENCES threads (id) ON DELETE CASCADE,
  CONSTRAINT fk_tr_user   FOREIGN KEY (user_id)   REFERENCES users (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Droits particuliers accordés à un membre (ex. see_reservations : voir qui a réservé quoi, sauf sur sa propre liste).
CREATE TABLE IF NOT EXISTS user_permissions (
  user_id    INT UNSIGNED NOT NULL,
  permission VARCHAR(40)  NOT NULL,
  PRIMARY KEY (user_id, permission),
  CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
