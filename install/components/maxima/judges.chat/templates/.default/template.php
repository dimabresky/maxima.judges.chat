<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
	die();
}

/** @var array $arResult */
/** @var CMain $APPLICATION */
/** @var string $templateFolder */
/** @var CBitrixComponentTemplate $this */

$signedParameters = $this->__component->getSignedParameters();
?>
<div
	class="maxima-judges-chat"
	id="maxima-judges-chat-<?= htmlspecialcharsbx($arResult['CHAT_UID']) ?>"
>
	<div class="maxima-judges-chat__collapsed">
		<span class="maxima-judges-chat__dot is-hidden" aria-hidden="true"></span>
		<button
			type="button"
			class="maxima-judges-chat__toggle button button_blue"
			aria-label="<?= htmlspecialcharsbx(GetMessage('MAXIMA_JUDGES_CHAT_TITLE')) ?>"
		>
			<span class="maxima-judges-chat__toggle-icon" aria-hidden="true">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="currentColor" focusable="false">
					<path d="M20 2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h4l4 4 4-4h4c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>
				</svg>
			</span>
		</button>
	</div>
	<div class="maxima-judges-chat__panel is-hidden">
		<div class="maxima-judges-chat__head">
			<span class="maxima-judges-chat__head-title"><?= htmlspecialcharsbx(GetMessage('MAXIMA_JUDGES_CHAT_TITLE')) ?></span>
			<button type="button" class="maxima-judges-chat__close" aria-label="close">&times;</button>
		</div>
		<div class="maxima-judges-chat__messages"></div>
		<form class="maxima-judges-chat__form" action="#" novalidate>
			<textarea
				class="maxima-judges-chat__input input"
				name="message"
				rows="2"
				placeholder="<?= htmlspecialcharsbx(GetMessage('MAXIMA_JUDGES_CHAT_PLACEHOLDER')) ?>"
				maxlength="2000"
			></textarea>
			<button type="submit" class="maxima-judges-chat__send button button_sm button_blue">
				<?= htmlspecialcharsbx(GetMessage('MAXIMA_JUDGES_CHAT_SEND')) ?>
			</button>
		</form>
	</div>
</div>

<script>
(function () {
	var root = document.getElementById('maxima-judges-chat-<?= CUtil::JSEscape($arResult['CHAT_UID']) ?>');
	if (!root || typeof jQuery === 'undefined' || typeof BX === 'undefined' || !BX.ajax || !BX.ajax.runComponentAction) {
		return;
	}
	var $root = jQuery(root);
	var signedParameters = <?= \Bitrix\Main\Web\Json::encode($signedParameters) ?>;
	var $panel = $root.find('.maxima-judges-chat__panel');
	var $collapsed = $root.find('.maxima-judges-chat__collapsed');
	var $dot = $root.find('.maxima-judges-chat__dot');
	var $messages = $root.find('.maxima-judges-chat__messages');
	var $form = $root.find('.maxima-judges-chat__form');
	var $input = $root.find('.maxima-judges-chat__input');

	var panelOpen = false;
	var maxMessageId = 0;
	var lastSeenId = 0;
	var pollTimer = null;

	function escapeHtml(s) {
		return jQuery('<div/>').text(s).html();
	}

	function renderMessage(m) {
		var ownClass = m.isOwn ? ' maxima-judges-chat__msg_own' : '';
		var pos = m.judgePosition ? '<span class="maxima-judges-chat__msg-pos">' + escapeHtml(m.judgePosition) + '</span>' : '';
		return (
			'<div class="maxima-judges-chat__msg' + ownClass + '" data-id="' + m.id + '">' +
				'<div class="maxima-judges-chat__msg-head">' +
					'<span class="maxima-judges-chat__msg-name">' + escapeHtml(m.authorFio) + '</span>' +
					pos +
					'<span class="maxima-judges-chat__msg-time">' + escapeHtml(m.dateCreate) + '</span>' +
				'</div>' +
				'<div class="maxima-judges-chat__msg-text">' + escapeHtml(m.message).replace(/\n/g, '<br>') + '</div>' +
			'</div>'
		);
	}

	function scrollBottom() {
		var el = $messages[0];
		if (el) {
			el.scrollTop = el.scrollHeight;
		}
	}

	function triggerNewMessageShake() {
		var el = $collapsed[0];
		if (!el) {
			return;
		}
		$collapsed.removeClass('maxima-judges-chat__collapsed--shake');
		void el.offsetWidth;
		$collapsed.addClass('maxima-judges-chat__collapsed--shake');
	}

	function applyNewMessages(list, fromPoll) {
		var i, m, showDot = false;
		for (i = 0; i < list.length; i++) {
			m = list[i];
			if (m.id > maxMessageId) {
				maxMessageId = m.id;
			}
			if (fromPoll && !panelOpen && !m.isOwn && m.id > lastSeenId) {
				showDot = true;
			}
			$messages.append(renderMessage(m));
		}
		if (showDot) {
			$dot.removeClass('is-hidden');
			triggerNewMessageShake();
		}
		if (panelOpen) {
			lastSeenId = maxMessageId;
			$dot.addClass('is-hidden');
			scrollBottom();
		}
	}

	function handleGetMessagesResponse(response) {
		if (!response || response.status !== 'success' || !response.data || !response.data.success) {
			return;
		}
		return response.data;
	}

	function loadHistory(cb) {
		BX.ajax.runComponentAction('maxima:judges.chat', 'getMessages', {
			mode: 'class',
			signedParameters: signedParameters,
			data: {
				history: 'Y',
				lastId: 0
			}
		}).then(function (response) {
			var res = handleGetMessagesResponse(response);
			if (!res) {
				return;
			}
			$messages.empty();
			maxMessageId = 0;
			if (res.messages && res.messages.length) {
				var j;
				for (j = 0; j < res.messages.length; j++) {
					if (res.messages[j].id > maxMessageId) {
						maxMessageId = res.messages[j].id;
					}
				}
				lastSeenId = maxMessageId;
				for (j = 0; j < res.messages.length; j++) {
					$messages.append(renderMessage(res.messages[j]));
				}
				scrollBottom();
			} else {
				lastSeenId = 0;
			}
			if (typeof cb === 'function') {
				cb();
			}
		});
	}

	function poll() {
		BX.ajax.runComponentAction('maxima:judges.chat', 'getMessages', {
			mode: 'class',
			signedParameters: signedParameters,
			data: {
				history: 'N',
				lastId: maxMessageId
			}
		}).then(function (response) {
			var res = handleGetMessagesResponse(response);
			if (!res || !res.messages || !res.messages.length) {
				return;
			}
			applyNewMessages(res.messages, true);
		});
	}

	function openPanel() {
		panelOpen = true;
		$collapsed.addClass('is-hidden');
		$panel.removeClass('is-hidden');
		lastSeenId = maxMessageId;
		$dot.addClass('is-hidden');
		scrollBottom();
		$input.focus();
	}

	function closePanel() {
		panelOpen = false;
		$panel.addClass('is-hidden');
		$collapsed.removeClass('is-hidden');
	}

	$root.find('.maxima-judges-chat__toggle').on('click', function () {
		openPanel();
	});
	$root.find('.maxima-judges-chat__close').on('click', function () {
		closePanel();
	});

	$form.on('submit', function (e) {
		e.preventDefault();
		var text = jQuery.trim($input.val());
		if (!text.length) {
			return;
		}
		BX.ajax.runComponentAction('maxima:judges.chat', 'sendMessage', {
			mode: 'class',
			signedParameters: signedParameters,
			data: {
				message: text
			}
		}).then(function (response) {
			var res = handleGetMessagesResponse(response);
			if (!res || !res.message) {
				return;
			}
			$input.val('');
			$messages.append(renderMessage(res.message));
			if (res.message.id > maxMessageId) {
				maxMessageId = res.message.id;
			}
			if (panelOpen) {
				lastSeenId = maxMessageId;
				$dot.addClass('is-hidden');
			}
			scrollBottom();
		});
	});

	loadHistory(function () {
		pollTimer = setInterval(poll, 4000);
	});
})();
</script>
