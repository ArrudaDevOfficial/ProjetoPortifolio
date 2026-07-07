import { useState } from 'react';
import { SortableContext, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { useDroppable } from '@dnd-kit/core';
import TaskCard from './TaskCard.jsx';
import { quickCreateTask, renameColumn, deleteColumn } from './api.js';

export default function Column({ column, isStandalone, employees, contentTypes, isAdminOrManager, onOpenTask, onTaskCreated, onColumnRenamed, onColumnDeleted, onApprovalToggled, justDroppedId }) {
    const [showForm, setShowForm] = useState(false);
    const [title, setTitle] = useState('');
    const [employeeId, setEmployeeId] = useState(employees[0]?.id ?? '');
    const [contentTypeId, setContentTypeId] = useState(contentTypes[0]?.id ?? '');
    const [editingTitle, setEditingTitle] = useState(false);
    const [columnTitle, setColumnTitle] = useState(column.title);
    const [columnColor, setColumnColor] = useState(column.color ?? '#5b3df0');
    const { setNodeRef } = useDroppable({ id: `column-${column.id}`, data: { columnId: column.id } });

    async function handleCreate(e) {
        e.preventDefault();
        const response = await quickCreateTask({
            column_id: column.id,
            title,
            employee_id: employeeId,
            ...(isStandalone ? {} : { content_type_id: contentTypeId }),
        });
        onTaskCreated(column.id, response.data.data.task);
        setTitle('');
        setShowForm(false);
    }

    async function handleRename(e) {
        e.preventDefault();
        const response = await renameColumn(column.id, columnTitle, columnColor);
        onColumnRenamed(column.id, response.data.data.column.title, response.data.data.column.color);
        setEditingTitle(false);
    }

    async function handleColorChange(e) {
        const nextColor = e.target.value;
        setColumnColor(nextColor);
        const response = await renameColumn(column.id, column.title, nextColor);
        onColumnRenamed(column.id, response.data.data.column.title, response.data.data.column.color);
    }

    async function handleDelete() {
        if (column.tasks.length > 0) {
            alert('Só é possível apagar colunas vazias.');
            return;
        }
        if (!confirm(`Apagar a coluna "${column.title}"?`)) return;
        await deleteColumn(column.id);
        onColumnDeleted(column.id);
    }

    return (
        <div
            className="bg-white rounded-lg shadow-md p-3 w-72 flex-shrink-0 transition-colors border-t-4"
            style={{ borderTopColor: column.color ?? '#5b3df0' }}
        >
            <div className="flex items-center justify-between mb-2 gap-2">
                {editingTitle ? (
                    <form onSubmit={handleRename} className="flex-1">
                        <input
                            className="w-full text-sm font-display rounded border-gray-300"
                            value={columnTitle}
                            onChange={(e) => setColumnTitle(e.target.value)}
                            onBlur={handleRename}
                            autoFocus
                        />
                    </form>
                ) : (
                    <h3
                        className={`font-display text-sm ${isAdminOrManager ? 'cursor-pointer' : ''}`}
                        onClick={() => isAdminOrManager && setEditingTitle(true)}
                    >
                        {column.title}
                    </h3>
                )}
                {isAdminOrManager && (
                    <div className="flex items-center gap-2 flex-shrink-0">
                        <input
                            type="color"
                            value={columnColor}
                            onChange={handleColorChange}
                            title="Cor da coluna"
                            className="w-5 h-5 rounded cursor-pointer border-0 p-0 bg-transparent"
                        />
                        <button onClick={handleDelete} className="text-xs text-red-500 transition-colors hover:text-red-700" title="Apagar coluna">×</button>
                    </div>
                )}
            </div>

            <SortableContext items={column.tasks.map((t) => t.id)} strategy={verticalListSortingStrategy}>
                <div ref={setNodeRef}>
                    {column.tasks.map((task) => (
                        <TaskCard
                            key={task.id}
                            task={task}
                            isStandalone={isStandalone}
                            onOpen={onOpenTask}
                            onApprovalToggled={onApprovalToggled}
                            justDropped={task.id === justDroppedId}
                        />
                    ))}
                </div>
            </SortableContext>

            {showForm ? (
                <form onSubmit={handleCreate} className="mt-2 space-y-1">
                    <input
                        className="w-full text-sm rounded border-gray-300"
                        placeholder="Título da tarefa"
                        value={title}
                        onChange={(e) => setTitle(e.target.value)}
                        required
                    />
                    <select className="w-full text-sm rounded border-gray-300" value={employeeId} onChange={(e) => setEmployeeId(e.target.value)}>
                        {employees.map((emp) => (
                            <option key={emp.id} value={emp.id}>{emp.name}</option>
                        ))}
                    </select>
                    {!isStandalone && (
                        <select className="w-full text-sm rounded border-gray-300" value={contentTypeId} onChange={(e) => setContentTypeId(e.target.value)}>
                            {contentTypes.map((ct) => (
                                <option key={ct.id} value={ct.id}>{ct.name}</option>
                            ))}
                        </select>
                    )}
                    <button type="submit" className="text-xs text-brand-purple font-semibold">Adicionar</button>
                </form>
            ) : (
                <button onClick={() => setShowForm(true)} className="text-xs text-gray-500 mt-2 transition-colors hover:text-brand-purple">+ nova tarefa</button>
            )}
        </div>
    );
}
