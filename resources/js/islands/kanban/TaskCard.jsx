import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { toggleTaskApproval } from './api.js';

export default function TaskCard({ task, isStandalone, onOpen, onApprovalToggled, justDropped }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({
        id: task.id,
        disabled: !task.can_edit,
        transition: {
            duration: 280,
            easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
        },
    });

    const style = {
        transform: CSS.Transform.toString(transform),
        transition,
    };

    const isApproved = task.client_approval_status === 'Aprovado';

    async function handleApprove(e) {
        e.stopPropagation();
        const response = await toggleTaskApproval(task.id);
        onApprovalToggled(task.id, response.data.data.task.client_approval_status);
    }

    if (isDragging) {
        return (
            <div
                ref={setNodeRef}
                style={style}
                {...attributes}
                {...listeners}
                className="rounded-lg border-2 border-dashed border-gray-300 p-3 mb-2 h-[68px]"
            />
        );
    }

    return (
        <div
            ref={setNodeRef}
            style={style}
            {...attributes}
            {...listeners}
            onClick={() => onOpen(task)}
            className={`bg-white rounded-lg shadow p-3 mb-2 cursor-pointer animate-fade-in transition-shadow hover:shadow-md ${justDropped ? 'animate-settle' : ''}`}
        >
            <div className="flex items-start justify-between gap-2">
                <p className="font-semibold text-sm text-gray-800">{task.title}</p>
                {!isStandalone && (
                    <button
                        onClick={handleApprove}
                        onPointerDown={(e) => e.stopPropagation()}
                        className={`text-xs px-2 py-0.5 rounded-full whitespace-nowrap transition-colors ${isApproved ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'}`}
                    >
                        {isApproved ? '✓ Aprovado' : 'Aprovar'}
                    </button>
                )}
            </div>
            <p className="text-xs text-gray-500 mt-1">{task.employee.name}</p>
            <p className="text-xs text-gray-400 mt-1">{task.checklist_done}/{task.checklist_total} itens</p>
        </div>
    );
}
