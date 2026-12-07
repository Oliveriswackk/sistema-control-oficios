(function () {
    'use strict';

    const rootSelector = '#contenedorArbolRelaciones';
    const cardWidth = 260;
    const cardHeight = 136;
    const siblingGap = 64;
    const verticalGap = 78;
    const padding = 48;
    const minZoom = 0.25;
    const maxZoom = 2.4;
    const statusIcons = {
        registrado: 'fa-file-alt',
        en_seguimiento: 'fa-circle-notch',
        turnado: 'fa-share',
        vencido: 'fa-clock',
        cerrado: 'fa-check-circle',
        cancelado: 'fa-ban'
    };

    const state = {
        data: null,
        scene: null,
        nodes: new Map(),
        nodeData: new Map(),
        edges: [],
        parents: new Map(),
        children: new Map(),
        positions: new Map(),
        selectedId: null,
        zoom: 1,
        offsetX: 0,
        offsetY: 0,
        worldWidth: 0,
        worldHeight: 0,
        drag: null
    };

    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }
        return node;
    }

    function escapeId(value) {
        return String(value);
    }

    function formatDate(value) {
        if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return null;
        }

        const parts = value.split('-').map(Number);
        const date = new Date(parts[0], parts[1] - 1, parts[2]);

        return date.toLocaleDateString('es-MX', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
    }

    function makeShell(root) {
        root.innerHTML = `
            <section class="oficio-dag" aria-label="Trayectoria de relaciones">
                <div class="oficio-dag-toolbar">
                    <div class="oficio-dag-context" aria-live="polite"></div>
                    <div class="oficio-dag-legend" aria-label="Tipos de conexión">
                        <span class="oficio-dag-legend-item">
                            <span class="oficio-dag-legend-line"></span>
                            Respuesta
                        </span>
                        <span class="oficio-dag-legend-item">
                            <span class="oficio-dag-legend-line is-reference"></span>
                            Referencia
                        </span>
                    </div>
                    <div class="oficio-dag-controls" role="toolbar" aria-label="Controles del grafo">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                data-dag-action="zoom-out" aria-label="Reducir zoom" title="Reducir zoom">
                            <i class="fas fa-minus" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                data-dag-action="zoom-in" aria-label="Aumentar zoom" title="Aumentar zoom">
                            <i class="fas fa-plus" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                data-dag-action="center" aria-label="Recentrar trayectoria" title="Recentrar">
                            <i class="fas fa-crosshairs" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="oficio-dag-stage" tabindex="0"
                     aria-label="Grafo cronológico. Arrastre para desplazarse; use la rueda para acercar o alejar.">
                    <div class="oficio-dag-world">
                        <svg class="oficio-dag-edges" aria-hidden="true"></svg>
                        <div class="oficio-dag-nodes"></div>
                    </div>
                </div>
                <div class="oficio-dag-inspector" aria-live="polite"></div>
            </section>
        `;

        return {
            root: root,
            context: root.querySelector('.oficio-dag-context'),
            stage: root.querySelector('.oficio-dag-stage'),
            world: root.querySelector('.oficio-dag-world'),
            svg: root.querySelector('.oficio-dag-edges'),
            cards: root.querySelector('.oficio-dag-nodes'),
            inspector: root.querySelector('.oficio-dag-inspector'),
            controls: root.querySelector('.oficio-dag-controls')
        };
    }

    function clearScene() {
        if (state.scene) {
            state.scene.stage.removeEventListener('pointerdown', onPointerDown);
            state.scene.stage.removeEventListener('pointermove', onPointerMove);
            state.scene.stage.removeEventListener('pointerup', onPointerUp);
            state.scene.stage.removeEventListener('pointercancel', onPointerUp);
            state.scene.stage.removeEventListener('wheel', onWheel);
            state.scene.stage.removeEventListener('pointerleave', onPointerLeave);
            state.scene.cards.removeEventListener('pointerover', onCardPointerOver);
            state.scene.cards.removeEventListener('pointerout', onCardPointerOut);
            state.scene.cards.removeEventListener('click', onCardClick);
            state.scene.controls.removeEventListener('click', onControlClick);
            state.scene.stage.classList.remove('is-panning');
            state.scene.root.replaceChildren();
        }

        state.scene = null;
        state.nodes.clear();
        state.nodeData.clear();
        state.edges = [];
        state.parents.clear();
        state.children.clear();
        state.positions.clear();
        state.drag = null;
        state.worldWidth = 0;
        state.worldHeight = 0;
    }

    function destroy() {
        clearScene();
        state.data = null;
        state.selectedId = null;
    }

    function isRelationsTabVisible() {
        const tab = document.querySelector('#detalle-relaciones');
        return Boolean(tab && tab.classList.contains('active'));
    }

    function buildTreeMaps() {
        const nodes = state.data.nodos || [];

        nodes.forEach(function (node) {
            const id = escapeId(node.id);
            const parentId = node.padre_id === null || node.padre_id === undefined
                ? null
                : escapeId(node.padre_id);

            state.nodeData.set(id, node);
            state.parents.set(id, parentId);
            state.children.set(id, []);
        });

        state.edges = (state.data.conexiones_principales || []).slice();
        state.edges.forEach(function (edge) {
            const source = escapeId(edge.origen_id);
            const target = escapeId(edge.destino_id);
            if (!state.children.has(source) || !state.children.has(target)) {
                return;
            }
            state.children.get(source).push(target);
        });

        state.children.forEach(function (children) {
            children.sort(function (left, right) {
                const leftNode = state.nodeData.get(left);
                const rightNode = state.nodeData.get(right);
                return (leftNode?.respuesta_orden || 0) -
                    (rightNode?.respuesta_orden || 0);
            });
        });
    }

    function layoutTree() {
        const rootId = escapeId(state.data.raiz_id);
        const widths = new Map();
        const measuring = new Set();
        const positioned = new Set();
        let maxDepth = 0;

        function measureSubtree(id) {
            if (widths.has(id)) {
                return widths.get(id);
            }
            if (measuring.has(id)) {
                return cardWidth;
            }
            measuring.add(id);
            const children = state.children.get(id) || [];
            const childWidths = children.map(function (childId) {
                return measureSubtree(childId);
            });
            let width = cardWidth;

            if (childWidths.length === 1) {
                width = Math.max(width, childWidths[0]);
            } else if (childWidths.length > 1) {
                width = childWidths.reduce(function (total, childWidth) {
                    return total + childWidth;
                }, 0) + siblingGap * (childWidths.length - 1);
            }

            measuring.delete(id);
            widths.set(id, width);
            return width;
        }

        function placeSubtree(id, left, depth) {
            if (positioned.has(id)) {
                return;
            }
            positioned.add(id);
            maxDepth = Math.max(maxDepth, depth);

            const width = measureSubtree(id);
            const children = state.children.get(id) || [];
            state.positions.set(id, {
                x: left + (width - cardWidth) / 2,
                y: padding + depth * (cardHeight + verticalGap)
            });

            const childWidths = children.map(function (childId) {
                return measureSubtree(childId);
            });

            if (children.length === 1) {
                placeSubtree(
                    children[0],
                    left + (width - childWidths[0]) / 2,
                    depth + 1
                );
                return;
            }

            const totalChildrenWidth = childWidths.reduce(
                function (total, childWidth) {
                    return total + childWidth;
                },
                0
            ) + siblingGap * Math.max(0, children.length - 1);
            let childLeft = left + (width - totalChildrenWidth) / 2;

            children.forEach(function (childId, index) {
                placeSubtree(childId, childLeft, depth + 1);
                childLeft += childWidths[index] + siblingGap;
            });
        }

        const rootWidth = measureSubtree(rootId);
        placeSubtree(rootId, padding, 0);
        let nextDisconnectedLeft = padding + rootWidth + siblingGap;

        (state.data.nodos || []).forEach(function (node) {
            const id = escapeId(node.id);
            if (!positioned.has(id)) {
                const disconnectedWidth = measureSubtree(id);
                placeSubtree(id, nextDisconnectedLeft, 0);
                state.worldWidth = Math.max(
                    state.worldWidth || 0,
                    nextDisconnectedLeft + disconnectedWidth + padding
                );
                nextDisconnectedLeft += disconnectedWidth + siblingGap;
            }
        });

        state.worldWidth = Math.max(
            state.worldWidth || 0,
            rootWidth + padding * 2
        );
        state.worldHeight = padding * 2 +
            (maxDepth + 1) * cardHeight + maxDepth * verticalGap;
    }

    function createStatus(node) {
        const status = element(
            'span',
            'oficio-dag-status is-' +
                (node.estado?.clave || 'neutral')
        );
        const icon = element('i', 'fas ' +
            (statusIcons[node.estado?.clave] || 'fa-file-alt'));
        icon.setAttribute('aria-hidden', 'true');
        status.appendChild(icon);
        status.appendChild(document.createTextNode(
            node.estado?.nombre || 'Sin estado'
        ));
        return status;
    }

    function createCard(node) {
        const id = escapeId(node.id);
        const card = element('button', 'oficio-dag-node');
        card.type = 'button';
        card.dataset.oficioId = id;
        card.setAttribute('aria-pressed', 'false');
        card.setAttribute(
            'aria-label',
            [
                node.numero_oficio || 'Oficio sin número',
                node.estado?.nombre || 'Sin estado',
                node.asunto || 'Sin asunto',
                id === escapeId(state.data.actual_id) ? 'Oficio actual' : ''
            ].filter(Boolean).join('. ')
        );
        card.style.left = '0px';
        card.style.top = '0px';

        if (id === escapeId(state.data.actual_id)) {
            card.classList.add('is-current');
        }

        const top = element('span', 'oficio-dag-node-top');
        const number = element('span', 'oficio-dag-number');
        const rank = Number(node.total_respuestas) > 1
            ? element('span', 'oficio-dag-response-order',
                '#' + node.respuesta_orden)
            : null;
        number.textContent = node.numero_oficio || 'Sin número';
        if (rank) {
            number.prepend(rank);
        }
        top.appendChild(number);
        top.appendChild(createStatus(node));
        card.appendChild(top);

        if (id === escapeId(state.data.actual_id)) {
            card.appendChild(element(
                'span',
                'oficio-dag-current',
                'Oficio actual'
            ));
        }

        card.appendChild(element(
            'span',
            'oficio-dag-subject',
            node.asunto || 'Sin asunto'
        ));

        const relevantDate = formatDate(
            node.fecha_recepcion || node.fecha_oficio
        );
        const meta = [
            node.tipo_nombre || null,
            relevantDate
                ? (node.fecha_recepcion ? 'Recibido ' : 'Oficio ') +
                    relevantDate
                : null
        ].filter(Boolean).join(' · ');
        card.appendChild(element('span', 'oficio-dag-meta', meta));

        state.nodes.set(id, card);
        return card;
    }

    function svgElement(tag) {
        return document.createElementNS('http://www.w3.org/2000/svg', tag);
    }

    function drawEdges() {
        const svg = state.scene.svg;
        [
            ['oficio-dag-arrow', '#dadce0'],
            ['oficio-dag-arrow-active', '#1a73e8'],
            ['oficio-dag-reference-arrow', '#9aa0a6'],
            ['oficio-dag-reference-arrow-active', '#1a73e8']
        ].forEach(function (definition) {
            const marker = svgElement('marker');
            marker.setAttribute('id', definition[0]);
            marker.setAttribute('viewBox', '0 0 10 10');
            marker.setAttribute('refX', '8');
            marker.setAttribute('refY', '5');
            marker.setAttribute('markerWidth', '5');
            marker.setAttribute('markerHeight', '5');
            marker.setAttribute('orient', 'auto-start-reverse');
            const arrow = svgElement('path');
            arrow.setAttribute('d', 'M 0 0 L 10 5 L 0 10 z');
            arrow.setAttribute('fill', definition[1]);
            marker.appendChild(arrow);
            svg.appendChild(marker);
        });

        (state.edges || []).forEach(function (edge) {
            appendEdge(edge, false);
        });
        (state.data.conexiones_referenciales || []).forEach(function (edge) {
            appendEdge(edge, true);
        });
    }

    function appendEdge(edge, isReference) {
        const sourceId = escapeId(edge.origen_id);
        const targetId = escapeId(edge.destino_id);
        const source = state.positions.get(sourceId);
        const target = state.positions.get(targetId);
        if (!source || !target) {
            return;
        }

        const path = svgElement('path');
        const sourceCenterX = source.x + cardWidth / 2;
        const targetCenterX = target.x + cardWidth / 2;
        let startX;
        let startY;
        let endX;
        let endY;
        let curve;

        if (!isReference) {
            startX = sourceCenterX;
            startY = source.y + cardHeight;
            endX = targetCenterX;
            endY = target.y;
            curve = Math.max(26, Math.abs(endY - startY) * .45);
            path.setAttribute(
                'd',
                `M ${startX} ${startY} C ${startX} ${startY + curve}, ` +
                    `${endX} ${endY - curve}, ${endX} ${endY}`
            );
        } else if (Math.abs(source.y - target.y) > 8) {
            const sourceAbove = source.y < target.y;
            startX = sourceCenterX;
            startY = sourceAbove ? source.y + cardHeight : source.y;
            endX = targetCenterX;
            endY = sourceAbove ? target.y : target.y + cardHeight;
            const direction = endY >= startY ? 1 : -1;
            curve = Math.max(30, Math.abs(endY - startY) * .4);
            path.setAttribute(
                'd',
                `M ${startX} ${startY} C ${startX} ${startY + curve * direction}, ` +
                    `${endX} ${endY - curve * direction}, ${endX} ${endY}`
            );
        } else {
            const sourceLeft = sourceCenterX < targetCenterX;
            startX = source.x + (sourceLeft ? cardWidth : 0);
            startY = source.y + cardHeight / 2;
            endX = target.x + (sourceLeft ? 0 : cardWidth);
            endY = target.y + cardHeight / 2;
            curve = Math.max(30, Math.abs(endX - startX) * .4);
            const direction = sourceLeft ? 1 : -1;
            path.setAttribute(
                'd',
                `M ${startX} ${startY} C ${startX + curve * direction} ${startY}, ` +
                    `${endX - curve * direction} ${endY}, ${endX} ${endY}`
            );
        }

        path.setAttribute('class', 'oficio-dag-edge' +
            (isReference ? ' is-reference' : ''));
        path.dataset.edgeFrom = sourceId;
        path.dataset.edgeTo = targetId;
        if (!isReference || edge.direccional) {
            path.setAttribute(
                'marker-end',
                isReference
                    ? 'url(#oficio-dag-reference-arrow)'
                    : 'url(#oficio-dag-arrow)'
            );
        }

        const title = svgElement('title');
        title.textContent = isReference
            ? (edge.tipo_nombre || 'Referencia')
            : 'Respuesta';
        path.appendChild(title);
        state.scene.svg.appendChild(path);

        const anchorRadius = isReference ? 2.2 : 2.7;
        const sourceVertical = startX === sourceCenterX;
        const targetVertical = endX === targetCenterX;
        const anchorPoints = [
            sourceVertical
                ? [
                    startX,
                    startY + (startY > source.y + cardHeight / 2
                        ? anchorRadius
                        : -anchorRadius)
                ]
                : [
                    startX + (startX > sourceCenterX
                        ? anchorRadius
                        : -anchorRadius),
                    startY
                ],
            targetVertical
                ? [
                    endX,
                    endY + (endY > target.y + cardHeight / 2
                        ? anchorRadius
                        : -anchorRadius)
                ]
                : [
                    endX + (endX > targetCenterX
                        ? anchorRadius
                        : -anchorRadius),
                    endY
                ]
        ];
        anchorPoints.forEach(function (point) {
            const anchor = svgElement('circle');
            anchor.setAttribute('class', 'oficio-dag-edge-anchor' +
                (isReference ? ' is-reference' : ''));
            anchor.setAttribute('cx', point[0]);
            anchor.setAttribute('cy', point[1]);
            anchor.setAttribute('r', anchorRadius);
            anchor.dataset.edgeFrom = sourceId;
            anchor.dataset.edgeTo = targetId;
            state.scene.svg.appendChild(anchor);
        });
    }

    function addContextChip(container, iconName, label) {
        const chip = element('span', 'oficio-dag-context-chip');
        const icon = element('i', 'fas ' + iconName);
        icon.setAttribute('aria-hidden', 'true');
        chip.appendChild(icon);
        chip.appendChild(document.createTextNode(label));
        container.appendChild(chip);
    }

    function showInspector(node) {
        const inspector = state.scene.inspector;
        const statusKey = node.estado?.clave || 'neutral';
        const isFinal = node.estado?.es_final === true;
        const responseCount = Number(node.respuestas_vinculadas) || 0;
        const requiresResponse = node.requiere_respuesta === true ||
            Number(node.requiere_respuesta) === 1;
        const hasPendingTurnados = node.turnados_activos_cierre === true;
        const context = [];

        if (!isFinal && requiresResponse) {
            if (responseCount === 0) {
                context.push({
                    icon: 'fa-hourglass-half',
                    label: 'Esperando respuesta'
                });
            } else {
                context.push({
                    icon: 'fa-reply',
                    label: responseCount > 1
                        ? responseCount + ' respuestas'
                        : 'Respuesta recibida'
                });
            }
        }

        if (!isFinal && hasPendingTurnados) {
            context.push({
                icon: 'fa-users',
                label: 'Con turnados pendientes'
            });
        } else if (!isFinal && responseCount > 0) {
            context.push({
                icon: 'fa-check',
                label: 'Listo para cierre manual'
            });
        }

        inspector.replaceChildren();
        const primary = element('div', 'oficio-dag-inspector-primary');
        const number = element(
            'span',
            'oficio-dag-inspector-number',
            node.numero_oficio || 'Oficio sin número'
        );
        number.title = number.textContent;
        primary.appendChild(number);

        const status = element(
            'span',
            'oficio-dag-status oficio-dag-inspector-status is-' + statusKey
        );
        const statusIcon = element('i', 'fas ' +
            (statusIcons[statusKey] || 'fa-file-alt'));
        statusIcon.setAttribute('aria-hidden', 'true');
        status.appendChild(statusIcon);
        status.appendChild(document.createTextNode(
            node.estado?.nombre || 'Sin estado'
        ));
        primary.appendChild(status);

        const subject = element(
            'span',
            'oficio-dag-inspector-subject',
            node.asunto || 'Sin asunto'
        );
        subject.title = node.asunto || 'Sin asunto';
        primary.appendChild(subject);
        inspector.appendChild(primary);

        if (context.length) {
            const secondary = element('div', 'oficio-dag-inspector-context');
            context.forEach(function (item) {
                addContextChip(secondary, item.icon, item.label);
            });
            inspector.appendChild(secondary);
        }
    }

    function lineageFor(id) {
        const lineage = new Set([id]);
        let parentId = state.parents.get(id);

        while (parentId && !lineage.has(parentId)) {
            lineage.add(parentId);
            parentId = state.parents.get(parentId);
        }

        const pending = [id];
        while (pending.length) {
            const current = pending.pop();
            (state.children.get(current) || []).forEach(function (childId) {
                if (!lineage.has(childId)) {
                    lineage.add(childId);
                    pending.push(childId);
                }
            });
        }
        return lineage;
    }

    function setLineageHighlight(id) {
        const lineage = lineageFor(id);
        state.nodes.forEach(function (card, nodeId) {
            const included = lineage.has(nodeId);
            card.classList.toggle('is-dimmed', !included);
            card.classList.toggle('is-highlighted', included);
        });
        state.scene.svg.querySelectorAll(
            '.oficio-dag-edge, .oficio-dag-edge-anchor'
        ).forEach(
            function (edge) {
                const included = lineage.has(edge.dataset.edgeFrom) &&
                    lineage.has(edge.dataset.edgeTo);
                edge.classList.toggle('is-dimmed', !included);
                edge.classList.toggle('is-highlighted', included);
                if (edge.hasAttribute('marker-end')) {
                    edge.setAttribute(
                        'marker-end',
                        included
                            ? (edge.classList.contains('is-reference')
                                ? 'url(#oficio-dag-reference-arrow-active)'
                                : 'url(#oficio-dag-arrow-active)')
                            : (edge.classList.contains('is-reference')
                                ? 'url(#oficio-dag-reference-arrow)'
                                : 'url(#oficio-dag-arrow)')
                    );
                }
            }
        );
    }

    function clearLineageHighlight() {
        if (!state.scene) {
            return;
        }
        state.scene.root.querySelectorAll(
            '.is-dimmed, .is-highlighted'
        ).forEach(function (node) {
            node.classList.remove('is-dimmed', 'is-highlighted');
        });
        state.scene.svg.querySelectorAll('.oficio-dag-edge[marker-end]')
            .forEach(function (edge) {
                edge.setAttribute(
                    'marker-end',
                    edge.classList.contains('is-reference')
                        ? 'url(#oficio-dag-reference-arrow)'
                        : 'url(#oficio-dag-arrow)'
                );
            });
    }

    function restoreInspector() {
        const id = state.selectedId || escapeId(state.data.actual_id);
        const node = state.nodeData.get(id);
        if (node) {
            showInspector(node);
        }
    }

    function applyTransform() {
        if (!state.scene) {
            return;
        }
        state.scene.world.style.transform =
            `translate(${state.offsetX}px, ${state.offsetY}px) scale(${state.zoom})`;
    }

    function centerGraph() {
        if (!state.scene) {
            return;
        }

        const width = state.scene.stage.clientWidth;
        const height = state.scene.stage.clientHeight;
        const fit = Math.min(
            1,
            (width - 40) / state.worldWidth,
            (height - 40) / state.worldHeight
        );
        state.zoom = Math.max(minZoom, Math.min(maxZoom, fit));
        state.offsetX = (width - state.worldWidth * state.zoom) / 2;
        state.offsetY = (height - state.worldHeight * state.zoom) / 2;
        applyTransform();
    }

    function zoomAt(nextZoom, clientX, clientY) {
        if (!state.scene) {
            return;
        }

        const stageRect = state.scene.stage.getBoundingClientRect();
        const localX = clientX - stageRect.left;
        const localY = clientY - stageRect.top;
        const graphX = (localX - state.offsetX) / state.zoom;
        const graphY = (localY - state.offsetY) / state.zoom;
        state.zoom = Math.max(minZoom, Math.min(maxZoom, nextZoom));
        state.offsetX = localX - graphX * state.zoom;
        state.offsetY = localY - graphY * state.zoom;
        applyTransform();
    }

    function onPointerDown(event) {
        if (event.button !== 0 || event.target.closest('.oficio-dag-node')) {
            return;
        }
        state.drag = {
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            offsetX: state.offsetX,
            offsetY: state.offsetY
        };
        state.scene.stage.classList.add('is-panning');
        state.scene.stage.setPointerCapture(event.pointerId);
    }

    function onPointerMove(event) {
        if (!state.drag || state.drag.pointerId !== event.pointerId) {
            return;
        }
        state.offsetX = state.drag.offsetX + event.clientX - state.drag.x;
        state.offsetY = state.drag.offsetY + event.clientY - state.drag.y;
        applyTransform();
    }

    function onPointerUp(event) {
        if (!state.drag || state.drag.pointerId !== event.pointerId) {
            return;
        }
        state.drag = null;
        state.scene.stage.classList.remove('is-panning');
    }

    function onWheel(event) {
        event.preventDefault();
        const multiplier = event.deltaY < 0 ? 1.12 : 1 / 1.12;
        zoomAt(state.zoom * multiplier, event.clientX, event.clientY);
    }

    function onPointerLeave() {
        if (!state.scene || state.drag) {
            return;
        }
        clearLineageHighlight();
        restoreInspector();
    }

    function onCardPointerOver(event) {
        const card = event.target.closest('.oficio-dag-node');
        if (!card || !state.scene.cards.contains(card)) {
            return;
        }
        const related = event.relatedTarget;
        if (related && card.contains(related)) {
            return;
        }
        const id = card.dataset.oficioId;
        const node = state.nodeData.get(id);
        if (node) {
            setLineageHighlight(id);
            showInspector(node);
        }
    }

    function onCardPointerOut(event) {
        const card = event.target.closest('.oficio-dag-node');
        if (!card || !state.scene.cards.contains(card)) {
            return;
        }
        if (event.relatedTarget && card.contains(event.relatedTarget)) {
            return;
        }
        clearLineageHighlight();
        restoreInspector();
    }

    function onCardClick(event) {
        const card = event.target.closest('.oficio-dag-node');
        if (!card || !state.scene.cards.contains(card)) {
            return;
        }
        state.selectedId = card.dataset.oficioId;
        state.nodes.forEach(function (node, id) {
            const selected = id === state.selectedId;
            node.classList.toggle('is-selected', selected);
            node.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
        const selectedNode = state.nodeData.get(state.selectedId);
        if (selectedNode) {
            showInspector(selectedNode);
        }
    }

    function onControlClick(event) {
        const button = event.target.closest('[data-dag-action]');
        if (!button) {
            return;
        }
        const action = button.dataset.dagAction;
        if (action === 'center') {
            centerGraph();
        } else if (action === 'zoom-in') {
            const rect = state.scene.stage.getBoundingClientRect();
            zoomAt(state.zoom * 1.2, rect.left + rect.width / 2,
                rect.top + rect.height / 2);
        } else if (action === 'zoom-out') {
            const rect = state.scene.stage.getBoundingClientRect();
            zoomAt(state.zoom / 1.2, rect.left + rect.width / 2,
                rect.top + rect.height / 2);
        }
    }

    function render() {
        if (!state.data || !isRelationsTabVisible()) {
            return;
        }
        clearScene();

        const root = document.querySelector(rootSelector);
        if (!root) {
            return;
        }
        state.scene = makeShell(root);

        const nodes = state.data.nodos || [];
        if (nodes.length === 0) {
            state.scene.stage.appendChild(element(
                'div',
                'oficio-dag-empty',
                'No hay oficios en esta trayectoria.'
            ));
            return;
        }

        if (state.data.estado_general_final === true) {
            state.scene.context.textContent =
                'Todos los oficios de la trayectoria tienen estado final.';
        }

        buildTreeMaps();
        layoutTree();
        state.scene.world.style.width = state.worldWidth + 'px';
        state.scene.world.style.height = state.worldHeight + 'px';
        state.scene.svg.setAttribute('width', state.worldWidth);
        state.scene.svg.setAttribute('height', state.worldHeight);
        state.scene.svg.setAttribute(
            'viewBox',
            `0 0 ${state.worldWidth} ${state.worldHeight}`
        );
        drawEdges();

        nodes.forEach(function (node) {
            const card = createCard(node);
            const position = state.positions.get(escapeId(node.id));
            if (position) {
                card.style.left = position.x + 'px';
                card.style.top = position.y + 'px';
            }
            state.scene.cards.appendChild(card);
        });

        state.scene.stage.addEventListener('pointerdown', onPointerDown);
        state.scene.stage.addEventListener('pointermove', onPointerMove);
        state.scene.stage.addEventListener('pointerup', onPointerUp);
        state.scene.stage.addEventListener('pointercancel', onPointerUp);
        state.scene.stage.addEventListener('wheel', onWheel, { passive: false });
        state.scene.stage.addEventListener('pointerleave', onPointerLeave);
        state.scene.cards.addEventListener('pointerover', onCardPointerOver);
        state.scene.cards.addEventListener('pointerout', onCardPointerOut);
        state.scene.cards.addEventListener('click', onCardClick);
        state.scene.controls.addEventListener('click', onControlClick);

        centerGraph();
        restoreInspector();
    }

    function setTrajectory(data) {
        clearScene();
        state.data = data || null;
        state.selectedId = null;
        if (!state.data) {
            return;
        }
        if (isRelationsTabVisible()) {
            render();
        } else {
            const root = document.querySelector(rootSelector);
            if (root) {
                root.innerHTML = '';
            }
        }
    }

    function onRelationsTabShown() {
        render();
    }

    function onDetailModalShown() {
        if (isRelationsTabVisible()) {
            render();
        }
    }

    function onDetailModalHidden() {
        destroy();
    }

    $(document)
        .off('shown.bs.tab', '#detalle-relaciones-tab', onRelationsTabShown)
        .on('shown.bs.tab', '#detalle-relaciones-tab', onRelationsTabShown);

    $(document)
        .off('shown.bs.modal', '#modalDetalleOficio', onDetailModalShown)
        .on('shown.bs.modal', '#modalDetalleOficio', onDetailModalShown);

    $(document)
        .off('hidden.bs.modal', '#modalDetalleOficio', onDetailModalHidden)
        .on('hidden.bs.modal', '#modalDetalleOficio', onDetailModalHidden);

    window.OficioDag = {
        setTrajectory: setTrajectory,
        destroy: destroy
    };
}());
