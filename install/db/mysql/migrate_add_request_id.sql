-- Выполнить вручную на уже установленном модуле v1.0.0, если таблица создана без колонки REQUEST_ID.
ALTER TABLE `m_maxima_protocol_chat_message` ADD COLUMN `REQUEST_ID` int NOT NULL DEFAULT 0 AFTER `PROTOCOL_ID`;
ALTER TABLE `m_maxima_protocol_chat_message` ADD INDEX `ix_protocol_request` (`PROTOCOL_ID`, `REQUEST_ID`);
ALTER TABLE `m_maxima_protocol_chat_message` DROP INDEX `ix_protocol_last`;
ALTER TABLE `m_maxima_protocol_chat_message` ADD INDEX `ix_protocol_last` (`PROTOCOL_ID`, `REQUEST_ID`, `ID`);
