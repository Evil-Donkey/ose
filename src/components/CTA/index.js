"use client";

import { useEffect, useRef } from "react";
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import Image from "next/image";
import ResponsiveImage from "../ResponsiveImage";
import formatSectionLabel from '@/lib/formatSectionLabel';
import { getOptimizedImageProps } from "../../lib/imageUtils";
import CtaButton from "@/components/CtaFormModal/CtaButton";
import Container from "../Container";
import { useCompactSections } from "@/components/PageTheme";

gsap.registerPlugin(ScrollTrigger);

const CTA = ({ data, storiesData, imageHoverZoom = true }) => {
  const compact = useCompactSections();
    const ctaTitleRef = useRef([]);
    const ctaCopyRef = useRef(null);
    const ctaRef = useRef([]);

    const { title, copy, cta, sectionLabel } = data;

    // GSAP animations
    useEffect(() => {
        // // If storiesData is provided, only run animations when it's available
        // // If storiesData is not provided (used outside stories page), run immediately
        // if (storiesData !== undefined && !storiesData) return;

        // // Kill existing ScrollTriggers for this component
        // ScrollTrigger.getAll().forEach(trigger => {
        //     if (trigger.vars.trigger && (
        //         trigger.vars.trigger === ctaTitleRef.current ||
        //         trigger.vars.trigger === ctaCopyRef.current ||
        //         (Array.isArray(ctaRef.current) && ctaRef.current.includes(trigger.vars.trigger))
        //     )) {
        //         trigger.kill();
        //     }
        // });

        // const tl = gsap.timeline();
        // tl.to(ctaTitleRef.current, {
        //     x: 0,
        //     opacity: 1,
        //     duration: 2,
        //     ease: 'power4.out',
        //     stagger: 0.1,
        //     scrollTrigger: {
        //         trigger: ctaTitleRef.current,
        //         start: 'top 90%',
        //         scrub: 1.5,
        //         invalidateOnRefresh: true
        //     },
        // })
        // .to(ctaCopyRef.current, {
        //     opacity: 1,
        //     y: 0,
        //     duration: 1,
        //     ease: 'power4.out',
        //     scrollTrigger: {
        //         trigger: ctaCopyRef.current,
        //         start: 'top 90%',
        //         scrub: 1.5,
        //         invalidateOnRefresh: true
        //     },
        // })
        // .to(ctaRef.current, {
        //     opacity: 1,
        //     y: 0,
        //     duration: 1,
        //     ease: 'power4.out',
        //     stagger: 0.1,
        //     scrollTrigger: {
        //         trigger: ctaRef.current,
        //         start: 'top 90%',
        //         end: 'top 75%',
        //         scrub: 1.5,
        //         invalidateOnRefresh: true
        //     },
        // });

        // Refresh ScrollTrigger to recalculate positions
        ScrollTrigger.refresh();
    }, []); // Re-run when stories data changes

    return (
        <Container id={sectionLabel ? formatSectionLabel(sectionLabel) : undefined} className={compact ? "py-17" : "py-20"}>
            <div className="flex flex-col items-center text-center">
                {title && <h2 ref={ctaTitleRef} className="uppercase tracking-widest text:lg md:text-xl mb-8 text-center font-medium">{title}</h2>}
                {copy && <div ref={ctaCopyRef} className={`w-full ${compact ? "md:w-3/5" : "md:w-2/5"} text-center text-blue-02 mb-8`}>
                    <div className="text-base md:text-xl" dangerouslySetInnerHTML={{ __html: copy }} />
                </div>}
            </div>

            {/* CTA Grid */}
            {cta &&
                <div className={`grid grid-cols-1 gap-8 mt-5 2xl:mt-12 ${
                    cta.length === 1 ? 'md:grid-cols-1' :
                    cta.length === 2 ? 'md:grid-cols-2' :
                    cta.length === 3 ? 'lg:grid-cols-3' :
                    cta.length === 4 ? 'lg:grid-cols-4' :
                    'md:grid-cols-2' // fallback
                }`}>
                    {cta.map((cta, index) => {
                        const { smallTitle, largeTitle, copy, ctaLabel, ctaUrl, modalForm, backgroundImage } = cta;
                        return (
                            <div key={index} ref={el => ctaRef.current[index] = el} className={`relative overflow-hidden rounded-3xl group p-6 xl:p-8 2xl:p-12 ${!ctaLabel ? 'min-h-[600px] md:min-h-auto' : ''}`}>
                                {(() => {
                                    const imageProps = backgroundImage
                                        ? getOptimizedImageProps(backgroundImage, {
                                            context: 'card',
                                            index,
                                            className: `absolute inset-0 w-full h-full object-cover ${ctaLabel && imageHoverZoom ? 'group-hover:scale-110' : ''} transition-all duration-300`
                                        })
                                        : null;
                                    return imageProps ? <ResponsiveImage {...imageProps} /> : null;
                                })()}
                                {!ctaLabel && <div className="absolute inset-0 w-full h-2/3 bottom-0 top-auto bg-gradient-to-t from-black/90 to-black/0" />}
                                <div className={`relative z-10 flex flex-col items-center ${!ctaLabel ? 'justify-end' : 'justify-between'} h-full`}>
                                    <div className={`flex flex-col ${!ctaLabel ? 'md:aspect-7/6 justify-end' : ''}`}>
                                        <div>
                                            {smallTitle && <p className="text-xs md:text-sm text-white mb-4">{smallTitle}</p>}
                                            {largeTitle && <h3 className="text-2xl md:text-3xl/9 2xl:text-5xl text-white mb-6">{largeTitle}</h3>}
                                        </div>
                                        {copy && <div className="text-white mb-8 text-base md:text-lg flex flex-col gap-4" dangerouslySetInnerHTML={{ __html: copy }} />}
                                    </div>
                                    {ctaLabel && <CtaButton label={ctaLabel} href={ctaUrl} variant="light" colour="default" form={modalForm} />}
                                </div>
                            </div>
                        )
                    })}
                </div>
            }
        </Container>
    )
};

export default CTA;
