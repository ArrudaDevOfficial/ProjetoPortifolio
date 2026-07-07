import { useState } from 'react';
import { DndContext, DragOverlay, PointerSensor, closestCenter, useSensor, useSensors } from '@dnd-kit/core';
import Column from './Column.jsx';
import TaskModal from './TaskModal.jsx';
import TaskCardPreview from './TaskCardPreview.jsx';
import { createColumn, moveTask } from './api.js';

export default function KanbanBoard({ project, board, columns: initialColumns, employees, content_types: contentTypes, is_admin_or_manager: isAdminOrManager }) {
    const isStandalone = !project;
    const [columns, setColumns] = useState(initialColumns);
    const [openTask, setOpenTask] = useState(null);
    const [newColumnTitle, setNewColumnTitle] = useState('');
    const [newColumnColor, setNewColumnColor] = useState('#5b3df0');
    const [activeTask, setActiveTask] = useState(null);
    const [justDroppedId, setJustDroppedId] = useState(null);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 8 } })
    );

    function findColumnOfTask(taskId) {
        return columns.find((col) => col.tasks.some((t) => t.id === taskId));
    }

    function handleDragStart(event) {
        const column = findColumnOfTask(event.active.id);
        const task = column?.tasks.find((t) => t.id === event.active.id);
        setActiveTask(task ?? null);
    }

    async function handleDragEnd(event) {
        setActiveTask(null);
        const { active, over } = event;
        if (!over) return;

        const sourceColumn = findColumnOfTask(active.id);
        const overColumnId = over.data.current?.columnId ?? findColumnOfTask(over.id)?.id;
        const targetColumn = columns.find((col) => col.id === overColumnId);
        if (!sourceColumn || !targetColumn) return;

        const task = sourceColumn.tasks.find((t) => t.id === active.id);
        const withoutTask = targetColumn.tasks.filter((t) => t.id !== active.id);
        const overIndex = withoutTask.findIndex((t) => t.id === over.id);
        const targetPosition = overIndex === -1 ? withoutTask.length : overIndex;

        const previousColumns = columns;

        setColumns((cols) => cols.map((col) => {
            if (col.id === sourceColumn.id) {
                return { ...col, tasks: col.tasks.filter((t) => t.id !== active.id) };
            }
            if (col.id === targetColumn.id) {
                const next = [...withoutTask];
                next.splice(targetPosition, 0, task);
                return { ...col, tasks: next };
            }
            return col;
        }));

        setJustDroppedId(task.id);
        setTimeout(() => setJustDroppedId(null), 320);

        try {
            await moveTask(task.id, targetColumn.id, targetPosition);
        } catch (error) {
            setColumns(previousColumns);
        }
    }

    function handleTaskCreated(columnId, task) {
        setColumns((cols) => cols.map((col) => (
            col.id === columnId ? { ...col, tasks: [...col.tasks, task] } : col
        )));
    }

    function handleColumnRenamed(columnId, title, color) {
        setColumns((cols) => cols.map((col) => (col.id === columnId ? { ...col, title, color } : col)));
    }

    function handleColumnDeleted(columnId) {
        setColumns((cols) => cols.filter((col) => col.id !== columnId));
    }

    function handleApprovalToggled(taskId, newStatus) {
        setColumns((cols) => cols.map((col) => ({
            ...col,
            tasks: col.tasks.map((t) => (
                t.id === taskId ? { ...t, client_approval_status: newStatus } : t
            )),
        })));
    }

    async function handleCreateColumn(e) {
        e.preventDefault();
        if (!newColumnTitle.trim()) return;
        const response = await createColumn(
            { projectId: project?.id, boardId: board?.id },
            newColumnTitle,
            newColumnColor
        );
        setColumns((cols) => [...cols, { ...response.data.data.column, tasks: [] }]);
        setNewColumnTitle('');
    }

    return (
        <div>
            {isAdminOrManager && (
                <form onSubmit={handleCreateColumn} className="flex gap-2 px-4 pt-4">
                    <input
                        className="text-sm rounded border-gray-300"
                        placeholder="Nova coluna"
                        value={newColumnTitle}
                        onChange={(e) => setNewColumnTitle(e.target.value)}
                    />
                    <input
                        type="color"
                        value={newColumnColor}
                        onChange={(e) => setNewColumnColor(e.target.value)}
                        title="Cor da coluna"
                        className="w-8 h-8 rounded cursor-pointer border-0 p-0 bg-transparent"
                    />
                    <button type="submit" className="text-xs text-brand-purple font-semibold">+ nova coluna</button>
                </form>
            )}

            <DndContext
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragStart={handleDragStart}
                onDragEnd={handleDragEnd}
                onDragCancel={() => setActiveTask(null)}
            >
                <div className="flex gap-4 overflow-x-auto p-4">
                    {columns.map((column) => (
                        <Column
                            key={column.id}
                            column={column}
                            isStandalone={isStandalone}
                            employees={employees}
                            contentTypes={contentTypes}
                            isAdminOrManager={isAdminOrManager}
                            onOpenTask={setOpenTask}
                            onTaskCreated={handleTaskCreated}
                            onColumnRenamed={handleColumnRenamed}
                            onColumnDeleted={handleColumnDeleted}
                            onApprovalToggled={handleApprovalToggled}
                            justDroppedId={justDroppedId}
                        />
                    ))}
                </div>

                <DragOverlay>
                    {activeTask ? <TaskCardPreview task={activeTask} isStandalone={isStandalone} /> : null}
                </DragOverlay>
            </DndContext>

            {openTask && (
                <TaskModal task={openTask} isStandalone={isStandalone} onClose={() => setOpenTask(null)} />
            )}
        </div>
    );
}
