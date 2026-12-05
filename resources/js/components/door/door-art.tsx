import art from './door-art.svg?raw';

/**
 * The other half of the door, from 1024px: an abstract composition in Boogle's colours, its motto and what it is.
 */
export function DoorArt() {
    return (
        <aside className="door-art" aria-hidden="true">
            <div className="door-figure" dangerouslySetInnerHTML={{ __html: art }} />
            <div className="door-copy">
                <p className="door-eyebrow">Exceptions & uptime</p>
                <h2 className="door-motto">
                    See what broke. <span>Fix it.</span>
                </h2>
                <p className="door-caption">Every exception and every outage of your Laravel apps, the moment it happens.</p>
            </div>
        </aside>
    );
}
