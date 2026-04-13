CREATE TABLE IF NOT EXISTS m_maxima_protocol_chat_message (
	ID int NOT NULL AUTO_INCREMENT,
	PROTOCOL_ID int NOT NULL,
	AUTHOR_ID int NOT NULL,
	MESSAGE text NOT NULL,
	DATE_CREATE datetime NOT NULL,
	PRIMARY KEY (ID),
	KEY ix_protocol_id (PROTOCOL_ID),
	KEY ix_protocol_last (PROTOCOL_ID, ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
